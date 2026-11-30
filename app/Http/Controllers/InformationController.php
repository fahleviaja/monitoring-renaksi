<?php

namespace App\Http\Controllers;

use Illuminate\View\View;

class InformationController extends Controller
{
    public function __invoke(): View
    {
        return view('informasi');
    }
}
