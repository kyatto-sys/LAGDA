<?php

namespace App\Http\Controllers;

use App\Mail\AdditionalVehicleMail;
use App\Mail\CredentialsMail;
use App\Mail\RenewalMail;
use App\Mail\VehicleAddedMail;
use App\Models\AdminAuditLog;
use App\Models\RegistrationRequest;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

use Endroid\QrCode\Builder\Builder;
use Endroid\QrCode\Writer\SvgWriter;
use Illuminate\Support\Facades\Crypt;

// VERIFY DOCUMENTS CONTROLLER (Admin)
// Here the admin reviews the submitted registration/renewal applications.
// This is the most critical part of the system:
// - index(): list of all PENDING requests (searchable, filterable)
// - show(): full details of a request + whether the plate number is already taken
// - approve(): when approved — creates a USER account (if new), a VEHICLE,
//   issues a STICKER NUMBER (S25-001 format), creates an ENCRYPTED QR code,
//   and sends an EMAIL to the student
// - reject(): rejects the request (also sends an email for additional vehicles)
class VerifyDocumentController extends Controller
{
    // Main page: list of pending requests (10 per page).
    public function index(Request $request)
    {
        $query = RegistrationRequest::with('user')
            ->where('status', 'pending');

        if ($request->type && $request->type !== 'all') {
            $query->where('type', $request->type);
        }

        if ($request->search) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->whereHas('user', function ($q) use ($search) {
                    $q->where('name', 'like', '%' . $search . '%')
                      ->orWhere('sr_code', 'like', '%' . $search . '%');
                });
                $q->orWhere('form_data->sr_code', 'like', '%' . $search . '%');
                $q->orWhere('form_data->first_name', 'like', '%' . $search . '%');
                $q->orWhere('form_data->last_name', 'like', '%' . $search . '%');
                $q->orWhere('form_data->plate_number', 'like', '%' . $search . '%')
                  // The Type and Submission Date columns too, so the box
                  // answers the same list the eye reads.
                  ->orWhere('type', 'like', '%' . $search . '%')
                  ->orWhere('created_at', 'like', '%' . $search . '%');
            });
        }

        $requests = $query->latest()->get();

        // Plate => the name on it, so the list can say WHO already holds
        // that plate: a duplicate is only useful with the name attached.
        $existingPlates = Vehicle::whereNotNull('plate_number')
            ->with('user:id,name')
            ->get(['plate_number', 'user_id'])
            ->mapWithKeys(fn ($v) => [$v->plate_number => $v->user->name ?? 'another student']);

        // Request id => the G-Suite email on it that CANNOT receive mail.
        // The checker answers from its cache for repeats, and unknowns are
        // deliberately silent — the list only warns when a verdict is sure,
        // the same rule the approve action enforces. Only fresh filings are
        // asked: their approval would CREATE an account, which is exactly
        // the moment the mailbox has to be real. Renewals and additional
        // vehicles belong to accounts that already exist — they are never
        // blocked, so marking them would only panic without a reason.
        $deadMailboxes = collect();
        foreach ($requests as $req) {
            if ($req->user_id) {
                continue;
            }

            $gsuite = trim((string) ($req->form_data['gsuite_account'] ?? ''));
            if ($gsuite === '') {
                continue;
            }

            // An account already carrying this SR code or email would only
            // be UPDATED by an approval, not created — the list stays calm.
            $srCode = $req->form_data['sr_code'] ?? null;
            $accountExists = ($srCode && User::where('sr_code', $srCode)->exists())
                || User::where('email', $gsuite)->exists();
            if ($accountExists) {
                continue;
            }

            if (\App\Services\GsuiteMailbox::exists($gsuite) === false) {
                $deadMailboxes->put($req->id, $gsuite);
            }
        }

        return view('auth.admin_verify', compact('requests', 'existingPlates', 'deadMailboxes'));
    }

    // ACTION: show the full details of a request.
    // Also checks if the plate number is already used by another student.
    public function show($id)
    {
        $req = RegistrationRequest::with('user')->findOrFail($id);

        $data = $req->form_data ?? [];
        $plateNumber = $data['plate_number'] ?? null;
        if ($plateNumber === 'N/A') {
            $plateNumber = null;
        }

        // A renewal carries the student's plate over from the very vehicle
        // being renewed — the record it collides with IS that vehicle's own
        // old, expired row, which the renewal exists to replace. Crying
        // "duplicate" would fire on every renewal, so (exactly like the
        // approve-time check) the rule speaks only for fresh filings.
        $duplicatePlate = null;
        if ($plateNumber && $req->type !== 'renewal') {
            $duplicatePlate = Vehicle::with('user')
                ->where('plate_number', $plateNumber)
                ->first();
        }

        return view('auth.admin_verify_show', compact('req', 'duplicatePlate'));
    }

    // HELPER: log an admin action to the audit log.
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

    // ACTION (the heart of the system): approve the request.
    // Steps: (1) check for duplicate plate, (2) find/create the User account,
    // (3) create the Vehicle, (4) issue the next sequential sticker number,
    // (5) create the encrypted QR, (6) send the email, (7) audit log.
    public function approve($id)
    {
        $req = RegistrationRequest::findOrFail($id);

        // ONE rule for "this cannot be approved" (a plate already on
        // somebody's account, a student already carrying the two vehicles
        // the system allows). The verify screens ask it BEFORE the admin
        // presses anything, so the press answers with the same words.
        $blocker = \App\Helpers\ApprovalBlocker::reason($req);
        if ($blocker) {
            return redirect()->back()->with('error', $blocker);
        }

        $data = $req->form_data ?? [];

        $nameParts = array_filter([$data['first_name'] ?? '', $data['middle_name'] ?? '', $data['last_name'] ?? '']);
        $fullName = implode(' ', $nameParts);
        $srCode = $data['sr_code'] ?? ($req->user?->sr_code ?? null);
        $plateNumber = $data['plate_number'] ?? null;
        if ($plateNumber === 'N/A') {
            $plateNumber = null;
        }
        $gsuite = $data['gsuite_account'] ?? null;
        $isNewUser = false;
        $isNewVehicle = false;

        // An E-Bike has no plate number. The form fills "N/A" for one and the
        // controller normalises that to null below, so anything that needs a
        // real password for a NEW account has to fall back to something usable:
        // a car uses its plate, an e-bike gets a fresh random temp password
        // (3 letters + 3 digits) that the student replaces on first setup.
        $isEBike = (($data['vehicle_type'] ?? null) === 'E-Bike')
            || (($data['plate_number'] ?? '') === 'N/A');
        if ($isEBike) {
            $tempPassword = substr(str_shuffle('ABCDEFGHIJKLMNOPQRSTUVWXYZ'), 0, 3)
                . str_pad((string) random_int(0, 999), 3, '0', STR_PAD_LEFT);
        } else {
            $tempPassword = $plateNumber ?: ($srCode ?: 'password');
        }

        // The plate is already on somebody's account? The blocker above
        // said so — that check lives in ONE place now, shared with the
        // verify screens.

        // additional_vehicle: user already exists, linked via user_id
        if ($req->type === 'additional_vehicle') {
            $user = $req->user;
        } else {
            if (!$req->user) {
                $user = $srCode ? User::where('sr_code', $srCode)->first() : null;
                if (!$user && $gsuite) {
                    $user = User::where('email', $gsuite)->first();
                }
                if (!$user) {
                    $email = $gsuite ?: ($srCode ? $srCode . '@placeholder.local' : null);
                    if (!$email) {
                        return redirect()->back()->with('error', 'Cannot create user: no email or sr_code provided.');
                    }
                    $user = User::create([
                        'name'            => $fullName ?: ($srCode ?? 'Unknown'),
                        'email'           => $email,
                        'password'        => $tempPassword,
                        'sr_code'         => $srCode,
                        'is_active'       => true,
                        'expiration_date' => now()->addYear()->toDateString(),
                    ]);
                    $user->setup_completed = false;
                    $user->save();
                    $isNewUser = true;
                }
            } else {
                $user = $req->user;
                if (!$user->expiration_date) {
                    $user->expiration_date = now()->addYear()->toDateString();
                    $user->save();
                }
            }

            if ($req->type === 'renewal') {
                $user->update([
                    'name'  => $fullName ?: $user->name,
                    'email' => $gsuite ?: $user->email,
                ]);
                $vehicleForRenewal = Vehicle::where('user_id', $user->id)
                    ->where('plate_number', $plateNumber)
                    ->first();
                if ($vehicleForRenewal) {
                    $vehicleForRenewal->update([
                        'vehicle_type' => $data['vehicle_type'] ?? $vehicleForRenewal->vehicle_type,
                        'model'        => $data['vehicle_model'] ?? $vehicleForRenewal->model,
                        'color'        => $data['vehicle_color'] ?? $vehicleForRenewal->color,
                    ]);
                }
            }
        }

        $vehicle = $plateNumber
            ? Vehicle::where('user_id', $user->id)
                ->where('plate_number', $plateNumber)
                ->first()
            : null;

        // An E-Bike carries no plate number — it is stored as null — so a
        // plate lookup can NEVER find it. Without this the account's own
        // e-bike was invisible to the approval: the application looked like
        // a brand-new THIRD vehicle, the two-vehicle cap then refused it
        // ("This student already has 2 registered vehicles"), and an e-bike
        // renewal never re-issued its sticker. The e-bike on file IS the
        // vehicle the application is about, so it is matched by its type.
        if (!$vehicle && $isEBike) {
            $vehicle = Vehicle::where('user_id', $user->id)
                ->where('vehicle_type', 'E-Bike')
                ->oldest()
                ->first();
        }

        // The two-vehicle cap was already checked by the blocker above —
        // one rule, shared with the verify screens.

        if (!$vehicle && $plateNumber) {
            // `plate_number` carries a UNIQUE index that counts REMOVED
            // vehicles as well, while every check above looks only at what is
            // registered right now — so a student re-applying for a plate they
            // once had, or anyone taking up a plate somebody else removed, gets
            // past all of them and then dies on the INSERT below (the error is
            // swallowed into a redirect to the home page, which reads as being
            // logged out). Reclaim the row first: when it is this same
            // person's own removed vehicle, put it back on the account with
            // the application's details; a row left by anyone else is dead and
            // simply goes — nothing references vehicles by id, so Remove
            // Vehicle taking one out of an account loses nothing here.
            $removed = Vehicle::withTrashed()->where('plate_number', $plateNumber)->first();

            if ($removed) {
                if ((int) $removed->user_id === (int) $user->id) {
                    $removed->restore();
                    $removed->update([
                        'vehicle_type'      => $data['vehicle_type'] ?? $removed->vehicle_type,
                        'model'             => $data['vehicle_model'] ?? $removed->model,
                        'color'             => $data['vehicle_color'] ?? $removed->color,
                        // Cleared so the QR is rebuilt below against the
                        // sticker this approval actually settles on.
                        'qr_code'           => null,
                        'qr_sticker_number' => null,
                    ]);
                    $vehicle = $removed;
                } else {
                    $removed->forceDelete();
                }
            }
        }

        if (!$vehicle) {
            $vehicle = Vehicle::create([
                'user_id'        => $user->id,
                'plate_number'   => $plateNumber,
                'vehicle_type'   => $data['vehicle_type'] ?? null,
                'model'          => $data['vehicle_model'] ?? null,
                'color'          => $data['vehicle_color'] ?? null,
                'status'         => 'approved',
                'valid_until'    => now()->addYear()->toDateString(),
            ]);

            $yearCode = now()->format('y');
            $lastSticker = Vehicle::where('sticker_number', 'like', "S{$yearCode}-%")
                ->pluck('sticker_number')
                ->map(fn ($s) => (int) substr((string) $s, -3))
                ->max();
            $nextNumber = $lastSticker ? $lastSticker + 1 : 1;
            $stickerNo = 'S' . $yearCode . '-' . str_pad($nextNumber, 3, '0', STR_PAD_LEFT);
            $vehicle->update(['sticker_number' => $stickerNo]);

            if (!$user->sticker_no) {
                $user->update(['sticker_no' => $stickerNo]);
            }
            $isNewVehicle = true;
        }

        if (!$vehicle->qr_code) {
            try {
                $qrData = Crypt::encryptString($user->sr_code . '|' . ($vehicle->sticker_number ?? ''));
                $result = (new Builder(
                    data: $qrData,
                    writer: new SvgWriter(),
                    size: 200,
                ))->build();
                $vehicle->update([
                    'qr_code'           => $result->getString(),
                    'qr_sticker_number' => $vehicle->sticker_number,
                ]);
            } catch (\Throwable $e) {
                Log::error('QR generation failed for vehicle ' . $vehicle->id . ': ' . $e->getMessage());
            }
        }

        if (!$vehicle->valid_until || $vehicle->valid_until->isPast()) {
            $yearCode = now()->format('y');
            $lastSticker = Vehicle::where('sticker_number', 'like', "S{$yearCode}-%")
                ->pluck('sticker_number')
                ->map(fn ($s) => (int) substr((string) $s, -3))
                ->max();
            $nextNumber = $lastSticker ? $lastSticker + 1 : 1;
            $newSticker = 'S' . $yearCode . '-' . str_pad($nextNumber, 3, '0', STR_PAD_LEFT);

            $vehicle->update([
                'valid_until'    => now()->addYear()->toDateString(),
                'sticker_number' => $newSticker,
            ]);

            $user->update(['sticker_no' => $newSticker]);
        }

        $req->update(['status' => 'approved', 'user_id' => $user->id]);

        $this->audit(
            'approve',
            "Approved {$req->type} for {$fullName} ({$srCode}), plate: {$plateNumber}",
            'registration_request',
            $req->id,
        );

        // The notice goes to the application's GSuite, with the account's
        // own email as the floor (they are the same address on every real
        // account). A renewal is why this block exists at all: it never
        // creates a Vehicle row, so the old `&& $isNewVehicle` gate meant
        // the student was never told their vehicle was renewed — and a
        // renewal record carries no gsuite_account of its own, so even a
        // looser gate would have found no address to write to.
        $dest = $gsuite ?: $user->email;
        $mailSent = false;

        if ($dest) {
            try {
                if ($req->type === 'renewal') {
                    Mail::to($dest)->send(new RenewalMail(
                        studentName: $fullName ?: ($user->name ?? 'Student'),
                        srCode: $srCode ?: ($user->sr_code ?? '—'),
                        plateNumber: $vehicle->plate_number ?? $plateNumber ?? '—',
                        stickerNumber: $vehicle->sticker_number ?? '—',
                        validUntil: $vehicle->valid_until?->format('F j, Y') ?? '—',
                    ));
                } elseif ($isNewVehicle) {
                    if ($isNewUser) {
                        Mail::to($dest)->send(new CredentialsMail(
                            studentName: $fullName ?: $srCode,
                            srCode: $srCode,
                            password: $tempPassword,
                        ));
                    } elseif ($req->type === 'additional_vehicle') {
                        Mail::to($dest)->send(new AdditionalVehicleMail(
                            studentName: $fullName ?: $srCode,
                            plateNumber: $vehicle->plate_number ?? $plateNumber ?? '—',
                            stickerNumber: $vehicle->sticker_number ?? '—',
                            action: 'approved',
                        ));
                    } else {
                        Mail::to($dest)->send(new VehicleAddedMail(
                            studentName: $fullName ?: $srCode,
                            srCode: $srCode,
                            plateNumber: $vehicle->plate_number ?? $plateNumber ?? '—',
                            stickerNumber: $vehicle->sticker_number ?? '—',
                            vehicleCount: $user->vehicles()->count(),
                        ));
                    }
                }
                $mailSent = true;
            } catch (\Throwable $e) {
                Log::error('Failed to send approval email: ' . $e->getMessage());
            }
        }

        // Build the success message — honest about whether the mail actually went out.
        $mailPart = $mailSent
            ? " Credentials sent to $dest."
            : " Credentials email failed; admin will follow up.";

        $vehiclePart = $req->type === 'additional_vehicle'
            ? "Additional vehicle approved for $fullName ($srCode). Notification sent to $dest."
            : "";

        $renewalPart = $req->type === 'renewal'
            ? "Renewal approved for " . ($fullName ?: $user->name) . " ($srCode). Renewal notice sent to $dest."
            : "";

        $newUserPart = $isNewUser
            ? "Request approved. Account created for $fullName ($srCode)." . $mailPart
            : "";

        $newVehiclePart = !$isNewUser && $req->type !== 'renewal' && $req->type !== 'additional_vehicle'
            ? "Request approved. New vehicle added to $fullName ($srCode)." . ($mailSent ? " Notification sent to $dest." : " Notification email failed; admin will follow up.")
            : "";

        $msg = $renewalPart
            ? $renewalPart
            : ($vehiclePart ? $vehiclePart : ($newUserPart ? $newUserPart : ($newVehiclePart ? $newVehiclePart : "Request approved.")));

        return redirect()->route('admin.manage_accounts')
            ->with('success', $msg);
    }

    // ACTION: reject the request (does not create an account or vehicle).
    public function reject($id)
    {
        $req = RegistrationRequest::findOrFail($id);

        if ($req->status !== 'pending') {
            return redirect()->back()->with('error', 'This request has already been processed.');
        }

        $req->update(['status' => 'rejected']);

        $data = $req->form_data ?? [];
        $nameParts = array_filter([$data['first_name'] ?? '', $data['middle_name'] ?? '', $data['last_name'] ?? '']);
        $fullName = implode(' ', $nameParts);
        $srCode = $data['sr_code'] ?? ($req->user?->sr_code ?? null);

        $this->audit(
            'reject',
            "Rejected {$req->type} for {$fullName} ({$srCode})",
            'registration_request',
            $req->id,
        );

        if ($req->type === 'additional_vehicle') {
            $gsuite = $data['gsuite_account'] ?? null;
            $plateNumber = $data['plate_number'] ?? '—';

            if ($gsuite) {
                try {
                    Mail::to($gsuite)->send(new AdditionalVehicleMail(
                        studentName: $fullName ?: 'Student',
                        plateNumber: $plateNumber,
                        stickerNumber: '—',
                        action: 'rejected',
                    ));
                } catch (\Throwable $e) {
                    Log::error('Failed to send rejection email: ' . $e->getMessage());
                }
            }
        }

        return back()->with('success', 'Request rejected.');
    }
}