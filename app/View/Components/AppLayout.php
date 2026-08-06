<?php

namespace App\View\Components;

use Illuminate\View\Component;
use Illuminate\View\View;

// COMPONENT: APP LAYOUT — galing sa Breeze.
// Ang <x-app-layout> na ginagamit sa mga page ng estudyante. Ang gawain
// nito ay i-wrap ang content ng page sa layouts/app.blade.php (ang
// master template na may navigation bar at sidebar).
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
