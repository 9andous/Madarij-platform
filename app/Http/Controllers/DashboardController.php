<?php

namespace App\Http\Controllers;

use App\Enums\Role;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    /**
     * Applicants go to their form or its status; team members see their home.
     */
    public function __invoke(Request $request): View|RedirectResponse
    {
        if ($request->user()->role === Role::Applicant) {
            return redirect()->route($request->user()->traineeApplication() ? 'journey' : 'apply');
        }

        return view('dashboard');
    }
}
