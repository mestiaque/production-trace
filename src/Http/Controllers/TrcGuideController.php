<?php

namespace ME\ProductionTrace\Http\Controllers;

use Illuminate\View\View;

/**
 * Bangla, standalone user guide for the whole Production Trace module —
 * intentionally does NOT extend the admin theme layout (it's a
 * self-contained reference document with its own visual identity), only
 * a "back" link at the top ties it to the host app.
 */
class TrcGuideController extends Controller
{
    public function index(): View
    {
        return view('production-trace::admin.guide.index');
    }
}
