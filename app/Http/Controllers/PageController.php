<?php

namespace App\Http\Controllers;

class PageController extends Controller
{
    /** Temporary page for sections that are not built yet, so nav links never 404. */
    public function comingSoon(string $title)
    {
        return view('pages.coming-soon', compact('title'));
    }
}
