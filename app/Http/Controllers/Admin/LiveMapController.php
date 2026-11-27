<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\View\View;

class LiveMapController extends Controller
{
    /**
     * Live map of the complaints this officer handles. Data arrives from the feed endpoint.
     */
    public function __invoke(): View
    {
        return view('admin.map');
    }
}
