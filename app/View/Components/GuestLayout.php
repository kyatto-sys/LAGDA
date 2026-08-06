<?php

namespace App\View\Components;

use Illuminate\View\Component;
use Illuminate\View\View;

// COMPONENT: GUEST LAYOUT — galing sa Breeze.
// Ang <x-guest-layout> na ginagamit sa mga PUBLIC pages (login, register,
// forgot password). I-wrap nito ang content sa layouts/guest.blade.php.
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
