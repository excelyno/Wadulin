<?php

namespace App\Http\Controllers;

use Illuminate\View\View;

class PublicMapController extends Controller
{
    /**
     * Public live map. Pins arrive from the feed endpoint and never expose the reporter.
     */
    public function __invoke(): View
    {
        return view('map');
    }
}
