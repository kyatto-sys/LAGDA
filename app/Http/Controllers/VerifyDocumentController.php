<?php

namespace App\Http\Controllers;

use App\Mail\CredentialsMail;
use App\Models\RegistrationRequest;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Endroid\QrCode\Builder\Builder;
use Endroid\QrCode\Writer\SvgWriter;

class VerifyDocumentController extends Controller
{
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
            });
        }

        $requests = $query->latest()->paginate(10);

        return view('auth.admin_verify', compact('requests'));
    }

    public function show($id)
    {
        $req = RegistrationRequest::with('user')->findOrFail($id);
        return view('auth.admin_verify_show', compact('req'));
    }

    public function approve($id)
    {
        $req = RegistrationRequest::findOrFail($id);
        $data = $req->form_data ?? [];

        $fullName = trim(($data['first_name'] ?? '') . ' ' . ($data['middle_name'] ?? '') . ' ' . ($data['last_name'] ?? ''));
        $srCode = $data['sr_code'] ?? null;
        $plateNumber = $data['plate_number'] ?? null;
        $gsuite = $data['gsuite_account'] ?? null;

        if (!$req->user) {
            $user = User::where('sr_code', $srCode)->orWhere('email', $gsuite)->first();
            if (!$user) {
                $user = User::create([
                    'name'      => $fullName ?: $srCode,
                    'email'     => $gsuite ?: $srCode,
                    'password'  => $plateNumber,
                    'sr_code'   => $srCode,
                    'is_active' => true,
                ]);
                $user->setup_completed = false;
                $user->save();
            }
        } else {
            $user = $req->user;
        }

        $vehicle = Vehicle::where('user_id', $user->id)
            ->where('plate_number', $plateNumber)
            ->first();

        if (!$vehicle) {
            $vehicle = Vehicle::create([
                'user_id'      => $user->id,
                'plate_number' => $plateNumber,
                'vehicle_type' => $data['vehicle_type'] ?? null,
                'model'        => $data['vehicle_model'] ?? null,
                'color'        => $data['vehicle_color'] ?? null,
                'status'       => 'approved',
            ]);
        }

        if (!$vehicle->qr_code) {
            $qrData = $user->sr_code . '|' . $vehicle->id;
            $result = (new Builder(
                data: $qrData,
                writer: new SvgWriter(),
                size: 200,
            ))->build();
            $vehicle->update(['qr_code' => $result->getString()]);
        }

        $req->update(['status' => 'approved', 'user_id' => $user->id]);

        if ($gsuite) {
            try {
                Mail::to($gsuite)->send(new CredentialsMail(
                    studentName: $fullName ?: $srCode,
                    srCode: $srCode,
                    password: $plateNumber,
                ));
            } catch (\Throwable $e) {
                // mail fail won't block approval
            }
        }

        return redirect()->route('admin.manage_accounts')
            ->with('success', "Request approved. Account created for $fullName ($srCode). Credentials sent to $gsuite.");
    }

    public function reject($id)
    {
        $req = RegistrationRequest::findOrFail($id);
        $req->update(['status' => 'rejected']);

        return back()->with('success', 'Request rejected.');
    }
}