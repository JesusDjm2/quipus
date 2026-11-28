<?php

namespace App\Http\Controllers;

use Illuminate\View\View;

class ExplorerController extends Controller
{
    public function index(): View
    {
        return view('explorer');
    }
}
