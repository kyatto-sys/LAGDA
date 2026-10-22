<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminAuditLog;
use App\Models\RegistrationRequest;
use App\Models\Vehicle;
use App\Models\User;
use App\Models\EntryRecord;
use App\Models\EntryLog;
use App\Models\DeniedEntry;
use App\Helpers\PhilippineProvinces;
use App\Services\VehicleRegistrationPdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

// MANAGE ACCOUNTS CONTROLLER (Admin)
// The biggest controller — here the student accounts are handled:
// - View the list of everyone with a vehicle (index)
// - View the full details of a student (show)
// - Activate / deactivate the account (so they can no longer enter the gate)
// - Update the sticker number
// - DELETE the account along with all related records and files
// Every action is recorded in the AdminAuditLog (as a trail of what was done).
class ManageAccountsController extends Controller
{
    // Main page: list of all accounts with vehicles (searchable).
    // ONE ROW PER ACCOUNT — a student with an additional vehicle shows both
    // sticker numbers comma-separated in the same cell.
    public function index(Request $request)
    {
        // The list is one row per account that has a vehicle. The search
        // used to sit INSIDE whereHas('vehicles'), which asked the vehicles
        // table for a name and an email it has never had — any search on
        // this page was a 500. The name and account live on the user and
        // the sticker on the vehicle, so each half searches its own table —
        // all of it INSIDE one group, so a match on either half cannot OR
        // its way past the Expired filter or the "has a vehicle" rule,
        // which each stand as a condition of their own.
        $view = $request->input('view') === 'expired' ? 'expired' : 'all';

        $users = User::when($request->filled('search'), function ($q) use ($request) {
                // Name, account, and the sticker number shown in the third
                // column — the thing an admin most often has in hand when
                // they come to this page.
                $search = $request->search;
                $q->where(function ($u) use ($search) {
                    $u->where(function ($uu) use ($search) {
                        $uu->where('name', 'like', "%{$search}%")
                           ->orWhere('email', 'like', "%{$search}%");
                    })->orWhereHas('vehicles', fn ($v) => $v->where('sticker_number', 'like', "%{$search}%"));
                });
            })
            ->when($view === 'expired', fn ($q) => $q->whereHas(
                'vehicles',
                fn ($v) => $v->whereDate('valid_until', '<', today())
            ))
            ->whereHas('vehicles')
            ->with(['vehicles' => fn ($q) => $q->oldest()])
            // HIGH TO LOW: the panel reads the newest account first —
            // 30, 29, 28 ... down to 1 — and the sticker numbers follow
            // the same way, so a row and its sticker always agree.
            ->orderByDesc('sr_code')
            ->orderByDesc('created_at')
            ->get();

        return view('auth.admin_accounts', compact('users'));
    }

    // View a student's full profile (their registration form, vehicles).
    public function show(Request $request, User $user)
    {
        $detail = $this->accountDetail($user);

        if (!$detail) {
            return redirect()->back()->with('error', 'No registration form found for this account.');
        }

        return view('auth.admin_accounts_show', $detail);
    }

    // Print: stream the filled official Vehicle Registration Form PDF
    // inline (opens in a new tab so the browser's print dialog takes over).
    // Exactly ONE vehicle goes on the sheet — whichever Vehicle tab the admin
    // was looking at, handed over as ?vehicle= and defaulting to the first —
    // and it lands on the FIRST copy only: Vehicle 1 in the VEHICLE 1 column,
    // any later vehicle in the VEHICLE 2 (Optional) column beside it.
    public function print(User $user, Request $request)
    {
        return $this->registrationForm(
            $this->accountDetail($user),
            'inline',
            'print_form',
            'Printed',
            $request->integer('vehicle') ?: null
        );
    }

    // Download: the very same form, but sent as a file attachment so the
    // browser saves it instead of opening it — this is the form the
    // "Download" button next to Print hands over. Same tab, same vehicle.
    public function download(User $user, Request $request)
    {
        return $this->registrationForm(
            $this->accountDetail($user),
            'attachment',
            'download_form',
            'Downloaded',
            $request->integer('vehicle') ?: null
        );
    }

    // Print / Download of the application BEING reviewed on the verify page.
    // accountDetail() only ever resolves APPROVED registrations, so it cannot
    // serve an application that is still pending — and pending is exactly what
    // an admin sitting on the verify page is looking at. These build the same
    // form from the request itself instead, so the buttons work either way.
    public function printRequest(RegistrationRequest $registration)
    {
        return $this->registrationForm($this->requestDetail($registration), 'inline', 'print_form', 'Printed');
    }

    public function downloadRequest(RegistrationRequest $registration)
    {
        return $this->registrationForm($this->requestDetail($registration), 'attachment', 'download_form', 'Downloaded');
    }

    // HELPER: build the registration-form PDF and send it. Print and
    // Download differ only in Content-Disposition, so they share one path.
    // $vehicleId is which Vehicle tab was on screen; verify's own print
    // routes leave it null and let the application decide the layout.
    private function registrationForm(?array $detail, string $disposition, string $action, string $verb, ?int $vehicleId = null)
    {
        if (!$detail) {
            return redirect()->back()->with('error', 'No registration form found for this account.');
        }

        $user = $detail['user'];

        try {
            $pdf = (new VehicleRegistrationPdf())->fill($this->pdfData($user, $detail, $vehicleId));
        } catch (\Throwable $e) {
            return redirect()->back()->with('error', 'Could not build the registration form.');
        }

        $this->audit($action, "{$verb} registration form of {$user->name} ({$user->sr_code})", $user->id ? 'user' : 'registration_request', $user->id ?? ($detail['req']->id ?? null));

        return response($pdf, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => $disposition . '; filename="' . ($user->sr_code ?: 'request-' . ($detail['req']->id ?? 0)) . '-vehicle-registration-form.pdf"',
        ]);
    }

    // HELPER: the same shape accountDetail() returns, but keyed on one
    // specific request instead of the account's approved one. Whatever
    // vehicles are already on file travel with it — an additional-vehicle
    // application is filed alongside them — while one still pending simply
    // has no Vehicle row yet, and pdfData() falls back to the form data.
    private function requestDetail(RegistrationRequest $registration): ?array
    {
        $user = $registration->user;

        // A FIRST-TIME application has no User row yet — the account is
        // created only when the admin approves it (see approve()). So a
        // transient User built from the submitted form stands in: enough for
        // the PDF, the audit line and the filename, and the buttons on the
        // verify page keep working exactly like Manage Accounts' own print.
        if (!$user) {
            $fd = $registration->form_data ?? [];
            $user = new User();
            $user->name = trim(implode(' ', array_filter([
                $fd['first_name'] ?? '', $fd['middle_name'] ?? '', $fd['last_name'] ?? '',
            ]))) ?: 'Applicant';
            $user->sr_code = $fd['sr_code'] ?? null;
        }

        // Without an account id there is nothing on file yet: a first-time
        // applicant owns no vehicles and has no approved registration.
        $vehicles = $user->id
            ? Vehicle::where('user_id', $user->id)->oldest()->get()
            : collect();

        $originalReq = $user->id
            ? RegistrationRequest::where('user_id', $user->id)
                ->where('status', 'approved')
                ->where('type', 'registration')
                ->latest()
                ->first()
            : null;

        return [
            'user'         => $user,
            'req'          => $registration,
            'vehicle'      => $vehicles->first(),
            'vehicles'     => $vehicles,
            'originalReq'  => $originalReq,
            // Tells pdfData() this is ONE application rather than an
            // account's whole record — see the layout rule there.
            'application'  => true,
        ];
    }

    // HELPER: map an account's data to the PDF filler's plain array.
    private function pdfData(User $user, array $detail, ?int $vehicleId = null): array
    {
        // The same fill as the two form screens (this record over the
        // account's earlier approved applications over the account itself),
        // but WITHOUT the '—' floor: plate_number and own_vehicle below are
        // matched, not drawn, and a '—' would answer a lookup that should
        // stay a miss. The floor lands on the printed values at the end.
        $fd = \App\Helpers\RegistrationFormBackfill::fill(
            $detail['req']->form_data ?? [],
            $user,
            $detail['req'] ?? null,
            floor: false
        );
        $vehicles = $detail['vehicles'];

        // The sheet's SECOND copy (Form 2, sections V-VIII) is never filled.
        // Only Form 1 takes information, and only into ONE of its two vehicle
        // columns — whichever matches the vehicle being printed.
        $v1 = null;
        $v2 = null;
        $v1Optional = null;

        // A pending application has no Vehicle rows yet — those are written
        // on approval — so its vehicle is taken from the submitted form.
        // When the plate is already on file (a renewal), the record's sticker
        // comes with it: the form has no sticker of its own.
        $onFile = ($fd['plate_number'] ?? '') === ''
            ? null
            : $vehicles->first(fn ($v) => $v->plate_number === $fd['plate_number']);

        $formVehicle = ($fd['plate_number'] ?? '') !== '' || ($fd['vehicle_model'] ?? '') !== ''
            ? (object) [
                'sticker_number' => $onFile?->sticker_number ?? '',
                'plate_number'   => ($fd['plate_number'] ?? '') !== '' ? ($fd['plate_number']) : ((($fd['vehicle_type'] ?? '') === 'E-Bike') ? 'N/A' : ''),
                'model'          => $fd['vehicle_model'] ?? '',
                'color'          => $fd['vehicle_color'] ?? '',
            ]
            : null;

        if ($detail['application'] ?? false) {
            // The verify page prints ONE application onto Form 1. The column
            // follows what is being applied for: a registration IS the primary
            // vehicle and takes VEHICLE 1, while an additional vehicle IS the
            // optional one and takes that column alone, leaving VEHICLE 1 blank
            // so the sheet states which column this application is for.
            if (($detail['req']->type ?? '') === 'additional_vehicle') {
                $v1Optional = $formVehicle;
            } else {
                $v1 = $formVehicle;
            }
        } else {
            // Manage Account prints the ONE vehicle whose tab the admin was on
            // — ?vehicle=, falling back to the account's first — onto Form 1:
            // Vehicle 1 goes in the VEHICLE 1 column, every later vehicle in
            // the VEHICLE 2 (Optional) column beside it. Nothing here reads the
            // approved form's vehicle list, so what prints is what is on file
            // RIGHT NOW: registering or removing a vehicle changes the very
            // next print instead of freezing the form as it was at approval.
            $pick = $vehicles->first(fn ($v) => $v->id === $vehicleId) ?? $vehicles->first();

            if ($pick && $vehicles->first()?->id === $pick->id) {
                $v1 = $pick;
            } else {
                $v1Optional = $pick;
            }
        }

        $title = fn (?string $v) => $v ? ucwords(mb_strtolower($v)) : '';

        $fullName = trim(implode(' ', array_filter([
            $fd['first_name'] ?? '', $fd['middle_name'] ?? '', $fd['last_name'] ?? '',
        ])));
        $fullName = $title($fullName);
        $isOwn = ($fd['own_vehicle'] ?? null) === 'on';

        // The template labels this cell "Old Sticker Number — renewal only",
        // so it is left EMPTY unless THAT vehicle has actually been renewed:
        // a student who has not renewed yet has no old sticker to record.
        // Plates are matched one by one, so renewing Vehicle 1 fills its cell
        // while Vehicle 2's stays blank — and the other way round. An
        // application printed from the verify page is judged by the request
        // on screen instead, since it may not be approved yet.
        $renewedPlates = RegistrationRequest::where('user_id', $user->id)
            ->where('status', 'approved')
            ->where('type', 'renewal')
            ->get()
            ->map(function (RegistrationRequest $r) {
                $data = $r->form_data;

                return is_array($data) ? ($data['plate_number'] ?? '') : '';
            })
            ->filter()
            ->all();

        if (($detail['application'] ?? false) && ($detail['req']->type ?? '') === 'renewal') {
            $renewedPlates[] = $fd['plate_number'] ?? '';
        }

        $renewed = fn ($v) => ($v->plate_number ?? '') !== ''
            && in_array($v->plate_number, $renewedPlates, true);

        $vehicleData = fn ($v) => $v ? [
            'sticker' => $renewed($v) ? ($v->sticker_number ?? '') : '',
            'plate'   => (($v->vehicle_type ?? '') === 'E-Bike') ? 'N/A' : ($v->plate_number ?? ''),
            'model'   => $title($v->model ?? ''),
            'color'   => $title($v->color ?? ''),
        ] : null;

        // A value the sheet prints is never empty: history and the account
        // already filled what was ever on file, '—' states the rest.
        $hole = fn ($v) => ($v === '' || $v === null) ? '—' : $v;

        return [
            'full_name'    => $fullName ?: '—',
            'sr_code'      => $fd['sr_code'] ?: $user->sr_code ?: '—',
            'contact'      => $hole($fd['contact_number'] ?? ''),
            'street'       => $hole($title($fd['full_address_street'] ?? '')),
            'city'         => $hole($title($fd['full_address_city'] ?? '')),
            'prov'         => $hole(PhilippineProvinces::name($fd['full_address_province'] ?? '')),
            'postal'       => $hole($fd['postal_code'] ?? ''),
            'vehicle_prov' => $hole(PhilippineProvinces::name($fd['full_address_province'] ?? '')),
            'owner'        => $hole($isOwn ? $fullName : $title($fd['guardian_name'] ?? '')),
            'owner_street' => $hole($title($isOwn ? ($fd['full_address_street'] ?? '') : ($fd['guardian_address_street'] ?? ''))),
            'owner_city'   => $hole($title($isOwn ? ($fd['full_address_city'] ?? '') : ($fd['guardian_address_city'] ?? ''))),
            'owner_prov'   => $hole(PhilippineProvinces::name($isOwn ? ($fd['full_address_province'] ?? '') : ($fd['guardian_address_province'] ?? ''))),
            'req_date'     => now()->format('F d, Y'),
            // A blank VEHICLE 1 column rather than null when the vehicle on
            // screen is the optional one, so Form 1 still prints whole.
            'v1'           => $vehicleData($v1) ?? ['sticker' => '', 'plate' => '', 'model' => '', 'color' => ''],
            // Form 2 — never filled: only the FIRST table takes information.
            'v2'           => $vehicleData($v2),
            // Form 1's Optional column: the verify application's vehicle, or
            // Manage Account's Vehicle 2 tab.
            'v1_optional'  => $vehicleData($v1Optional),
        ];
    }

    // HELPER: fetch the approved registration + vehicles for one student.
    // Returns null when the account has no approved registration form.
    private function accountDetail(User $user): ?array
    {
        $req = RegistrationRequest::where('user_id', $user->id)
            ->where('status', 'approved')
            ->latest()
            ->first();

        if (!$req) {
            return null;
        }

        // Get the original registration request for account type
        $originalReq = RegistrationRequest::where('user_id', $user->id)
            ->where('status', 'approved')
            ->where('type', 'registration')
            ->latest()
            ->first();

        $vehicles = Vehicle::where('user_id', $user->id)->oldest()->get();
        $vehicle = $vehicles->first();

        return compact('user', 'req', 'vehicle', 'vehicles', 'originalReq');
    }

    // HELPER: insert a record into the admin_audit_logs table.
    // All the actions below call this so there is a trail of what was done.
    private function audit(string $action, ?string $description = null, ?string $targetType = null, ?int $targetId = null): void
    {
        $admin = Auth::guard('admin')->user();
        AdminAuditLog::create([
            'admin_id'    => $admin?->id,
            'admin_name'  => $admin?->name ?? 'Unknown',
            'action'      => $action,
            'description' => $description,
            'target_type' => $targetType,
            'target_id'   => $targetId,
        ]);
    }

    // ACTION: deactivate the student's account (can no longer enter the gate).
    public function deactivate(User $user)
    {
        try {
            $user->update(['is_active' => false]);
            $this->audit('deactivate', "Deactivated account of {$user->name} ({$user->sr_code})", 'user', $user->id);
            return redirect()->route('admin.manage_accounts')
                ->with('success', 'Account deactivated successfully.');
        } catch (\Throwable $e) {
            return redirect()->route('admin.manage_accounts')
                ->with('error', 'Failed to deactivate account.');
        }
    }

    // ACTION: reactivate the account (can enter the gate again).
    public function activate(User $user)
    {
        try {
            $user->update(['is_active' => true]);
            $this->audit('activate', "Activated account of {$user->name} ({$user->sr_code})", 'user', $user->id);
            return redirect()->route('admin.manage_accounts')
                ->with('success', 'Account activated successfully.');
        } catch (\Throwable $e) {
            return redirect()->route('admin.manage_accounts')
                ->with('error', 'Failed to activate account.');
        }
    }

    // ACTION: change the student's sticker number (same on Vehicle and User).
    public function updateSticker(Request $request, User $user)
    {
        $request->validate([
            'sticker_number' => 'required|string|max:50',
            'vehicle_id'     => 'nullable|exists:vehicles,id',
        ]);

        try {
            $vehicle = $request->vehicle_id
                ? Vehicle::where('user_id', $user->id)->where('id', $request->vehicle_id)->first()
                : Vehicle::where('user_id', $user->id)->latest()->first();

            if (!$vehicle) {
                return redirect()->back()->with('error', 'No vehicle found for this account.');
            }

            $vehicle->update(['sticker_number' => $request->sticker_number]);
            $user->update(['sticker_no' => $request->sticker_number]);

            $this->audit('update_sticker', "Updated sticker for {$user->name} ({$user->sr_code}) to {$request->sticker_number}", 'user', $user->id);

            return redirect()->back()->with('success', 'Sticker number updated successfully.');
        } catch (\Throwable $e) {
            return redirect()->back()->with('error', 'Failed to update sticker number.');
        }
    }

    // ACTION: REMOVE ONE vehicle while the account itself stays.
    // Removal ERASES the vehicle — plate, model, colour, type, QR, validity
    // and the gate visits logged against its sticker — leaving only the
    // tombstone the offline kiosk needs to forget it. The account and its
    // other vehicles are untouched.
    // Only offered when the student has 2+ vehicles — an account must always
    // keep at least one, otherwise it drops out of Manage Accounts (which
    // lists by vehicle) and can no longer enter the gate.
    public function destroyVehicle(User $user, Vehicle $vehicle)
    {
        // Route-model binding resolves any vehicle — make sure it is ours.
        if ((int) $vehicle->user_id !== (int) $user->id) {
            return redirect()->back()->with('error', 'This vehicle does not belong to this account.');
        }

        // Soft-deleted rows are excluded, so this counts what is still live.
        $remaining = Vehicle::where('user_id', $user->id)->count();

        if ($remaining <= 1) {
            return redirect()->back()->with('error', 'An account must keep at least one vehicle. Delete the whole account instead if the student no longer has one.');
        }

        try {
            $plate   = $vehicle->plate_number;
            $sticker = $vehicle->sticker_number;

            // REMOVE = ERASE. Everything that DESCRIBES this vehicle goes
            // with it, so nothing of it is left behind: the plate is freed
            // for the very next application (it holds a UNIQUE index, and
            // keeping it is what used to break Approve), and its QR stops
            // resolving.
            $vehicle->update([
                'plate_number'      => null,
                'model'             => null,
                'color'             => null,
                'vehicle_type'      => null,
                'qr_code'           => null,
                'qr_sticker_number' => null,
                'valid_until'       => null,
            ]);

            // Soft delete AFTER the wipe: the row that survives is only a
            // tombstone (id + sticker_number), which /api/sync/students sends
            // as `deleted_vehicles` so the OFFLINE kiosk drops the vehicle
            // from its cache. No plate, no QR, no owner's details travel
            // with it — only the marker it is matched on.
            $vehicle->delete();

            // Its own gate visits go with it too. Skipped when a LIVE vehicle
            // has since been issued the same sticker — an admin can hand a
            // sticker to another vehicle, and that vehicle's history is not
            // this one's to delete.
            if ($sticker && !Vehicle::where('sticker_number', $sticker)->exists()) {
                EntryRecord::where('sticker_no', $sticker)->delete();
            }

            // Keep users.sticker_no pointing at a real vehicle when we just
            // removed the one it was set from.
            if ($user->sticker_no && $user->sticker_no === $sticker) {
                $fallback = Vehicle::where('user_id', $user->id)->oldest()->first();
                $user->update(['sticker_no' => $fallback?->sticker_number]);
            }

            $this->audit('delete_vehicle', "Removed vehicle {$plate} ({$sticker}) of {$user->name} ({$user->sr_code})", 'user', $user->id);

            return redirect()->back()->with('success', 'Vehicle removed. Its details and gate history were deleted; the account stays.');
        } catch (\Throwable $e) {
            Log::error('Failed to delete vehicle: ' . $e->getMessage());
            return redirect()->back()->with('error', 'Failed to delete vehicle.');
        }
    }

    // ACTION (most dangerous): delete the account and ALL of its records —
    // photo, documents, registration requests, vehicles, entry records,
    // entry logs, denied entries (the flagged page's refusals), sessions.
    // Wrapped in a DB::transaction so if anything fails, everything rolls
    // back — nothing is half-deleted.
    public function destroy(User $user)
    {
        try {
            DB::beginTransaction();

            $srCode = $user->sr_code;
            $email  = $user->email;
            $userId = $user->id;
            $userName = $user->name;

            // Clean up files
            if ($user->photo) {
                Storage::disk('public')->delete($user->photo);
            }

            $regRequests = RegistrationRequest::where('user_id', $userId)->orWhere(function ($q) use ($srCode) {
                $q->where('form_data->sr_code', $srCode);
            })->get();

            foreach ($regRequests as $req) {
                $docs = $req->documents ?? [];
                foreach ($docs as $doc) {
                    if (!empty($doc['path'])) {
                        Storage::disk('public')->delete($doc['path']);
                    }
                }
            }

            // The applications themselves go too, not just their files —
            // otherwise the verify page goes on serving a deleted student's
            // paperwork, request row and all.
            RegistrationRequest::where('user_id', $userId)
                ->orWhere('form_data->sr_code', $srCode)
                ->delete();

            // The account's vehicles go with it. They cannot outlive the
            // owner — vehicles.user_id cascades on delete — so this is a real
            // removal: the rows die with the account, plates freed for
            // re-issue and the encrypted QR payloads unreadable, rather than
            // lingering as orphans nobody owns.
            Vehicle::where('user_id', $userId)->forceDelete();

            EntryRecord::where('sr_code', $srCode)->delete();
            EntryLog::where('sr_code', $srCode)->delete();

            // The flagged-entries page reads three wells; these two belong to
            // the student, so they empty with the account. (The third — guard
            // warnings on camera photos — names no student, so no record of
            // this account lives in it.)
            DeniedEntry::where('sr_code', $srCode)->delete();

            DB::table('password_reset_tokens')->where('email', $email)->delete();
            DB::table('sessions')->where('user_id', $userId)->delete();

            $user->delete();

            DB::commit();

            $this->audit('delete', "Deleted account of {$userName} ({$srCode})", 'user', $userId);

            return redirect()->route('admin.manage_accounts')
                ->with('success', 'Account and all related records deleted successfully.');
        } catch (\Throwable $e) {
            DB::rollBack();
            Log::error('Failed to delete account: ' . $e->getMessage());
            return redirect()->back()->with('error', 'Failed to delete account.');
        }
    }
}