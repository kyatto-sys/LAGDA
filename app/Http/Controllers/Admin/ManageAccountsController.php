<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\User;
use App\Models\RegistrationRequest;
use App\Models\Vehicle;

class ManageAccountsController extends Controller
{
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

    public function show(Request $request, User $user)
    {
        $req = RegistrationRequest::where('user_id', $user->id)
            ->where('status', 'approved')
            ->latest()
            ->first();

        if (!$req) {
            return redirect()->back()->with('error', 'No registration form found for this account.');
        }

        $vehicles = Vehicle::where('user_id', $user->id)->oldest()->get();
        $vehicle = $vehicles->first();

        return view('auth.admin_accounts_show', compact('user', 'req', 'vehicle', 'vehicles'));
    }

    public function deactivate(User $user)
    {
        try {
            $user->update(['is_active' => false]);
            return redirect()->back()->with('success', 'Account deactivated successfully.');
        } catch (\Throwable $e) {
            return redirect()->back()->with('error', 'Failed to deactivate account.');
        }
    }

    public function activate(User $user)
    {
        try {
            $user->update(['is_active' => true]);
            return redirect()->back()->with('success', 'Account activated successfully.');
        } catch (\Throwable $e) {
            return redirect()->back()->with('error', 'Failed to activate account.');
        }
    }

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

            return redirect()->back()->with('success', 'Sticker number updated successfully.');
        } catch (\Throwable $e) {
            return redirect()->back()->with('error', 'Failed to update sticker number.');
        }
    }
}