<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\View\View;

class PanelController extends Controller
{
    public function inicio(Request $request): View
    {
        // Cada rol tiene su vista en resources/views/panel/{valor del rol}.blade.php
        return view('panel.'.$request->user()->rol->value);
    }
}
