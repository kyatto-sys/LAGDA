<?php

namespace App\Http\Controllers;

use App\Models\RegistrationRequest;
use Illuminate\Http\Request;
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
            $query->whereHas('user', function ($q) use ($request) {
                $q->where('name', 'like', '%' . $request->search . '%')
                  ->orWhere('sr_code', 'like', '%' . $request->search . '%');
            });
        }

        $requests = $query->latest()->paginate(10);

        return view('auth.admin_verify', compact('requests'));
    }

    public function approve($id)
    {
        $req = RegistrationRequest::findOrFail($id);
        $req->update(['status' => 'approved']);

        if ($req->user) {
            $vehicles = $req->user->vehicles()->where('status', 'pending')->get();
            foreach ($vehicles as $vehicle) {
                $qrData = $req->user->sr_code . '|' . $vehicle->id;
                $result = (new Builder(
                    data: $qrData,
                    writer: new SvgWriter(),
                    size: 200,
                ))->build();
                $vehicle->update([
                    'status' => 'approved',
                    'qr_code' => $result->getString(),
                ]);
            }
        }

        return back()->with('success', 'Request approved successfully.');
    }

    public function reject($id)
    {
        $req = RegistrationRequest::findOrFail($id);
        $req->update(['status' => 'rejected']);

        return back()->with('success', 'Request rejected.');
    }
}