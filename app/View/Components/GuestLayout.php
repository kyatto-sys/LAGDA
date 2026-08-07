<?php

namespace App\View\Components;

use Illuminate\View\Component;
use Illuminate\View\View;

// COMPONENT: GUEST LAYOUT — from Breeze.
// The <x-guest-layout> used on PUBLIC pages (login, register,
// forgot password). It wraps the content in layouts/guest.blade.php.
class GuestLayout extends Component
{
    /**
     * Get the view / contents that represents the component.
     */
    public function render(): View
    {
        return view('layouts.guest');
    }
}
