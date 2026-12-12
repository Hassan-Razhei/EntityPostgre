<?php

namespace App\Http\Controllers;

use Inertia\Inertia;

class EditorTestController extends Controller
{
    /**
     * Render the working editor sandbox for the development-only test route.
     */
    public function index()
    {
        return Inertia::render('Technologies/Editor/Sandbox');
    }
}
