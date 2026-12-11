<?php

namespace App\Http\Controllers;

use Illuminate\View\View;

class FoundationDashboardController extends Controller
{
    public function admin(): View
    {
        return view('foundation.dashboard', ['portal' => 'Admin']);
    }

    public function customer(): View
    {
        return view('foundation.dashboard', ['portal' => 'Customer']);
    }
}
