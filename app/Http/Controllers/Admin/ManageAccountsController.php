<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminAuditLog;
use App\Models\RegistrationRequest;
use App\Models\Vehicle;
use App\Models\User;
use App\Models\EntryRecord;
use App\Models\EntryLog;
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
    public function index(Request $request)
    {
        $vehicles = Vehicle::with('user')
            ->whereHas('user', function ($q) use ($request) {
                if ($search = $request->search) {
                    $q->where('name', 'like', "%{$search}%")
                      ->orWhere('email', 'like', "%{$search}%");
                }
            })
            ->latest()
            ->paginate(10)
            ->withQueryString();

        return view('auth.admin_accounts', compact('vehicles'));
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

    // Print: stream the filled official Vehicle Registration Form PDF.
    // Both copies on the sheet are filled identically (Vehicle 1 in the
    // VEHICLE 1 column, Vehicle 2 if any in the VEHICLE 2 column).
    public function print(User $user)
    {
        $detail = $this->accountDetail($user);

        if (!$detail) {
            return redirect()->back()->with('error', 'No registration form found for this account.');
        }

        try {
            $pdf = (new VehicleRegistrationPdf())->fill($this->pdfData($user, $detail));
        } catch (\Throwable $e) {
            return redirect()->back()->with('error', 'Could not build the registration form.');
        }

        $this->audit('print_form', "Printed registration form of {$user->name} ({$user->sr_code})", 'user', $user->id);

        return response($pdf, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="' . ($user->sr_code ?? 'user-' . $user->id) . '-vehicle-registration-form.pdf"',
        ]);
    }

    // HELPER: map an account's data to the PDF filler's plain array.
    private function pdfData(User $user, array $detail): array
    {
        $fd = $detail['req']->form_data ?? [];
        $vehicles = $detail['vehicles'];
        $v1 = $vehicles[0] ?? $detail['vehicle'];
        $v2 = $vehicles[1] ?? null;

        $title = fn (?string $v) => $v ? ucwords(mb_strtolower($v)) : '';

        $fullName = trim(implode(' ', array_filter([
            $fd['first_name'] ?? '', $fd['middle_name'] ?? '', $fd['last_name'] ?? '',
        ])));
        $fullName = $title($fullName);
        $isOwn = ($fd['own_vehicle'] ?? null) === 'on';

        $vehicleData = fn ($v) => $v ? [
            'sticker' => $v->sticker_number ?? '',
            'plate'   => $v->plate_number ?? '',
            'model'   => $title($v->model ?? ''),
            'color'   => $title($v->color ?? ''),
        ] : null;

        return [
            'full_name'    => $fullName,
            'sr_code'      => $fd['sr_code'] ?? $user->sr_code ?? '',
            'contact'      => $fd['contact_number'] ?? '',
            'street'       => $title($fd['full_address_street'] ?? ''),
            'city'         => $title($fd['full_address_city'] ?? ''),
            'prov'         => PhilippineProvinces::name($fd['full_address_province'] ?? ''),
            'postal'       => $fd['postal_code'] ?? '',
            'vehicle_prov' => PhilippineProvinces::name($fd['full_address_province'] ?? ''),
            'owner'        => $isOwn ? $fullName : $title($fd['guardian_name'] ?? ''),
            'owner_street' => $title($isOwn ? ($fd['full_address_street'] ?? '') : ($fd['guardian_address_street'] ?? '')),
            'owner_city'   => $title($isOwn ? ($fd['full_address_city'] ?? '') : ($fd['guardian_address_city'] ?? '')),
            'owner_prov'   => PhilippineProvinces::name($isOwn ? ($fd['full_address_province'] ?? '') : ($fd['guardian_address_province'] ?? '')),
            'req_date'     => now()->format('F d, Y'),
            'v1'           => $vehicleData($v1) ?? ['sticker' => '', 'plate' => '', 'model' => '', 'color' => ''],
            'v2'           => $vehicleData($v2),
        ];
    }

    // Download all submitted documents for one student as a ZIP file.
    public function documentsZip(User $user)
    {
        $detail = $this->accountDetail($user);

        if (!$detail) {
            return redirect()->back()->with('error', 'No registration form found for this account.');
        }

        $docs = collect($detail['req']->documents ?? [])
            ->filter(fn ($d) => !empty($d['path']) && Storage::disk('public')->exists($d['path']))
            ->values();

        if ($docs->isEmpty()) {
            return redirect()->back()->with('error', 'No documents found for this account.');
        }

        $tmpPath = tempnam(sys_get_temp_dir(), 'lagda_docs_') . '.zip';
        $zip = new \ZipArchive();
        if ($zip->open($tmpPath, \ZipArchive::CREATE | \ZipArchive::OVERWRITE) !== true) {
            return redirect()->back()->with('error', 'Could not build the ZIP file.');
        }

        foreach ($docs as $d) {
            $ext = pathinfo($d['path'], PATHINFO_EXTENSION);
            $label = trim(preg_replace('/[^A-Za-z0-9 _-]+/', '', $d['label'] ?? 'document')) ?: 'document';
            $zip->addFile(Storage::disk('public')->path($d['path']), $label . ($ext ? '.' . $ext : ''));
        }
        $zip->close();

        $this->audit('download_documents', "Downloaded documents of {$user->name} ({$user->sr_code}) as ZIP", 'user', $user->id);

        $fileName = ($user->sr_code ?? 'user-' . $user->id) . '-documents.zip';

        return response()->download($tmpPath, $fileName)->deleteFileAfterSend(true);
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

    // ACTION (most dangerous): delete the account and ALL related data —
    // photo, documents, entry records, entry logs, sessions. Wrapped in a DB::transaction
    // so if anything fails, everything rolls back — nothing is half-deleted.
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

            EntryRecord::where('sr_code', $srCode)->delete();
            EntryLog::where('sr_code', $srCode)->delete();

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