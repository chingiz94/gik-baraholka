<?php

namespace App\Http\Controllers;

use App\Queries\DashboardOverview;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(DashboardOverview $overview): View
    {
        return view('dashboard', $overview->data());
    }
}
