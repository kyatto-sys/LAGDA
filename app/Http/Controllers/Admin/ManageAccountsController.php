<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminAuditLog;
use App\Models\RegistrationRequest;
use App\Models\Vehicle;
use App\Models\User;
use App\Models\EntryRecord;
use App\Models\EntryLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

// CONTROLLER NG MANAGE ACCOUNTS (Admin)
// Ang pinakamalaking controller — dito hinahawakan ang mga account ng estudyante:
// - Tingnan ang listahan ng lahat ng may sasakyan (index)
// - Tingnan ang buong detalye ng isang estudyante (show)
// - I-activate / deactivate ang account (para hindi na makapasok sa gate)
// - I-update ang sticker number
// - I-DELETE ang account kasama ang lahat ng kaugnay na records at files
// Bawat aksyon ay nai-record sa AdminAuditLog (para may talaan ng ginawa).
class ManageAccountsController extends Controller
{
    // Main page: listahan ng lahat ng account na may sasakyan (searchable).
    public function index(Request $request)
    {
        $vehicles = Vehicle::with('user')
            ->whereHas('user', function ($q) use ($request) {
                if ($search = $request->search) {
                    $q->where('name', 'like', "%{$search}%")
                      ->orWhere('email', 'like', "%{$search}%");
                }
            })
            ->oldest()
            ->paginate(10)
            ->withQueryString();

        return view('auth.admin_accounts', compact('vehicles'));
    }

    // Tingnan ang buong profile ng isang estudyante (kanyang registration form, mga sasakyan).
    public function show(Request $request, User $user)
    {
        $req = RegistrationRequest::where('user_id', $user->id)
            ->where('status', 'approved')
            ->latest()
            ->first();

        if (!$req) {
            return redirect()->back()->with('error', 'No registration form found for this account.');
        }

        // Get the original registration request for account type
        $originalReq = RegistrationRequest::where('user_id', $user->id)
            ->where('status', 'approved')
            ->where('type', 'registration')
            ->latest()
            ->first();

        $vehicles = Vehicle::where('user_id', $user->id)->oldest()->get();
        $vehicle = $vehicles->first();

        return view('auth.admin_accounts_show', compact('user', 'req', 'vehicle', 'vehicles', 'originalReq'));
    }

    // HELPER: maglagay ng record sa admin_audit_logs table.
    // Tawag dito ang lahat ng action sa ibaba para may bakas ng ginawa.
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

    // AKSIYON: patigilin ang account ng estudyante (hindi na makakapasok sa gate).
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

    // AKSIYON: balik-sigla ang account (muli itong makakapasok sa gate).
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

    // AKSIYON: palitan ang sticker number ng estudyante (pareho sa Vehicle at sa User).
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

    // AKSIYON (pinaka-delikado): burahin ang account at LAHAT ng kaugnay na data —
    // photo, documents, entry records, entry logs, sessions. Naka-wrap sa DB::transaction
    // para kung may mabigo, maya-undan (rollback) ang lahat — walang kalahati ang matatanggal.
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