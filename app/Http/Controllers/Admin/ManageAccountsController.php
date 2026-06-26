<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\User;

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