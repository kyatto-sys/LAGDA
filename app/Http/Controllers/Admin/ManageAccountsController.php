<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\User;
use App\Models\RegistrationRequest;

class ManageAccountsController extends Controller
{
    public function index(Request $request)
    {
        $users = User::when($request->search, function ($q) use ($request) {
                $q->where('name', 'like', "%{$request->search}%")
                  ->orWhere('email', 'like', "%{$request->search}%");
            })
            ->paginate(10)
            ->withQueryString();

        return view('auth.admin_accounts', compact('users'));
    }

    public function show(User $user)
    {
        $req = RegistrationRequest::where('user_id', $user->id)
            ->where('status', 'approved')
            ->latest()
            ->first();

        if (!$req) {
            return redirect()->route('admin.manage_accounts')->with('error', 'No registration form found for this account.');
        }

        return view('auth.admin_accounts_show', compact('user', 'req'));
    }

    public function deactivate(User $user)
    {
        $user->update(['is_active' => false]);

        return redirect()->back()->with('success', 'Account deactivated successfully.');
    }

    public function activate(User $user)
    {
        $user->update(['is_active' => true]);

        return redirect()->back()->with('success', 'Account activated successfully.');
    }
}