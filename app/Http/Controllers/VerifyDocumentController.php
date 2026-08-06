<?php

namespace App\Http\Controllers;

use App\Mail\AdditionalVehicleMail;
use App\Mail\CredentialsMail;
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

// CONTROLLER NG VERIFY DOCUMENTS (Admin)
// Dito sinusuri ng admin ang mga isinumiteng registration/renewal applications.
// Ito ang pinaka-masusing bahagi ng sistema:
// - index(): listahan ng lahat ng PENDING requests (searchable, filterable)
// - show(): buong detalye ng isang request + kung may kaparehong plate number
// - approve(): kapag aprubado — gumagawa ng USER account (kung bago), ng VEHICLE,
//   nag-isyu ng STICKER NUMBER (S25-001 format), gumagawa ng ENCRYPTED QR code,
//   at nagpapadala ng EMAIL sa estudyante
// - reject(): tinatanggihan ang request (may email din para sa additional vehicle)
class VerifyDocumentController extends Controller
{
    // Main page: listahan ng pending requests (10 kada page).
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
                $q->orWhere('form_data->plate_number', 'like', '%' . $search . '%');
            });
        }

        $requests = $query->latest()->paginate(10);

        $existingPlates = Vehicle::whereNotNull('plate_number')
            ->pluck('plate_number')
            ->flip();

        return view('auth.admin_verify', compact('requests', 'existingPlates'));
    }

    // AKSIYON: ipakita ang buong detalye ng isang request.
    // Sinusuri rin kung ang plate number ay may kapareho na sa ibang estudyante.
    public function show($id)
    {
        $req = RegistrationRequest::with('user')->findOrFail($id);

        $data = $req->form_data ?? [];
        $plateNumber = $data['plate_number'] ?? null;

        $duplicatePlate = null;
        if ($plateNumber) {
            $duplicatePlate = Vehicle::with('user')
                ->where('plate_number', $plateNumber)
                ->first();
        }

        return view('auth.admin_verify_show', compact('req', 'duplicatePlate'));
    }

    // HELPER: magtala ng admin action sa audit log.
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

    // AKSIYON (ang puso ng sistema): i-approve ang request.
    // Hakbang: (1) i-check ang duplicate plate, (2) hanapin/gumawa ng User account,
    // (3) gumawa ng Vehicle, (4) mag-isyu ng sticker number na sunod-sunod,
    // (5) gumawa ng encrypted QR, (6) magpadala ng email, (7) i-audit log.
    public function approve($id)
    {
        $req = RegistrationRequest::findOrFail($id);

        if ($req->status !== 'pending') {
            return redirect()->back()->with('error', 'This request has already been processed.');
        }

        $data = $req->form_data ?? [];

        $nameParts = array_filter([$data['first_name'] ?? '', $data['middle_name'] ?? '', $data['last_name'] ?? '']);
        $fullName = implode(' ', $nameParts);
        $srCode = $data['sr_code'] ?? ($req->user?->sr_code ?? null);
        $plateNumber = $data['plate_number'] ?? null;
        $gsuite = $data['gsuite_account'] ?? null;
        $isNewUser = false;
        $isNewVehicle = false;

        if ($plateNumber && $req->type !== 'renewal') {
            $existingVehicle = Vehicle::where('plate_number', $plateNumber)->first();
            if ($existingVehicle) {
                $ownerName = $existingVehicle->user->name ?? 'another student';
                return redirect()->back()->with('error', "Plate number \"$plateNumber\" is already registered to $ownerName. Duplicate plate numbers are not allowed.");
            }
        }

        // additional_vehicle: user already exists, linked via user_id
        if ($req->type === 'additional_vehicle') {
            $user = $req->user;
            if (!$user) {
                return redirect()->back()->with('error', 'User not found for this request.');
            }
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
                        'password'        => $plateNumber,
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

        $vehicle = Vehicle::where('user_id', $user->id)
            ->where('plate_number', $plateNumber)
            ->first();

        if (!$vehicle && $user->vehicles()->count() >= 2) {
            return redirect()->back()->with('error', 'This student already has 2 registered vehicles. Cannot approve more.');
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
                $vehicle->update(['qr_code' => $result->getString()]);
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

        if ($gsuite && $isNewVehicle) {
            try {
                if ($isNewUser) {
                    Mail::to($gsuite)->send(new CredentialsMail(
                        studentName: $fullName ?: $srCode,
                        srCode: $srCode,
                        password: $plateNumber,
                    ));
                } elseif ($req->type === 'additional_vehicle') {
                    Mail::to($gsuite)->send(new AdditionalVehicleMail(
                        studentName: $fullName ?: $srCode,
                        plateNumber: $vehicle->plate_number ?? $plateNumber,
                        stickerNumber: $vehicle->sticker_number ?? '—',
                        action: 'approved',
                    ));
                } else {
                    Mail::to($gsuite)->send(new VehicleAddedMail(
                        studentName: $fullName ?: $srCode,
                        srCode: $srCode,
                        plateNumber: $vehicle->plate_number ?? $plateNumber,
                        stickerNumber: $vehicle->sticker_number ?? '—',
                        vehicleCount: $user->vehicles()->count(),
                    ));
                }
            } catch (\Throwable $e) {
                Log::error('Failed to send approval email: ' . $e->getMessage());
            }
        }

        $msg = $req->type === 'additional_vehicle'
            ? "Additional vehicle approved for $fullName ($srCode). Notification sent to $gsuite."
            : ($isNewUser
                ? "Request approved. Account created for $fullName ($srCode). Credentials sent to $gsuite."
                : "Request approved. New vehicle added to $fullName ($srCode). Notification sent to $gsuite.");

        return redirect()->route('admin.manage_accounts')
            ->with('success', $msg);
    }

    // AKSIYON: i-reject ang request (hindi gumagawa ng account o sasakyan).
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