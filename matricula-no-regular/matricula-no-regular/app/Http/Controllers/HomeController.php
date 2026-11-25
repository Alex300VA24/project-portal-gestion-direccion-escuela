<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

/** Envía a cada usuario autenticado a su panel según el rol. */
class HomeController extends Controller
{
    public function __invoke(Request $r)
    {
        return redirect()->route($r->user()->homeRoute());
    }
}
