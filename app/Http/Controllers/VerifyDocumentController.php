<?php

namespace App\Http\Controllers;

use App\Models\RegistrationRequest;
use Illuminate\Http\Request;

class VerifyDocumentController extends Controller
{
    // Show all pending requests
    public function index(Request $request)
    {
        $query = RegistrationRequest::with('user')
            ->where('status', 'pending');

        // Filter by type (registration / renewal)
        if ($request->type && $request->type !== 'all') {
            $query->where('type', $request->type);
        }

        // Search by name or SR code
        if ($request->search) {
            $query->whereHas('user', function ($q) use ($request) {
                $q->where('name', 'like', '%' . $request->search . '%')
                  ->orWhere('sr_code', 'like', '%' . $request->search . '%');
            });
        }

        $requests = $query->latest()->paginate(10);

        return view('verify_document', compact('requests'));
    }

    // Approve a request
    public function approve($id)
    {
        $req = RegistrationRequest::findOrFail($id);
        $req->update(['status' => 'approved']);

        // Also mark the user's vehicle as approved
        if ($req->user && $req->user->vehicle) {
            $req->user->vehicle->update(['status' => 'approved']);
        }

        return back()->with('success', 'Request approved successfully.');
    }

    // Reject a request
    public function reject($id)
    {
        $req = RegistrationRequest::findOrFail($id);
        $req->update(['status' => 'rejected']);

        return back()->with('success', 'Request rejected.');
    }
}