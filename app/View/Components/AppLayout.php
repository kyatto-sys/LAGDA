<?php

namespace App\View\Components;

use Illuminate\View\Component;
use Illuminate\View\View;

// COMPONENT: APP LAYOUT — from Breeze.
// The <x-app-layout> used on the student pages. Its job
// is to wrap the page content in layouts/app.blade.php (the
// master template with navigation bar and sidebar).
class AppLayout extends Component
{
    /**
     * Get the view / contents that represents the component.
     */
    public function render(): View
    {
        return view('layouts.app');
    }
}
