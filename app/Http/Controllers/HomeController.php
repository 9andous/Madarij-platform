<?php

namespace App\Http\Controllers;

use App\Models\Cohort;
use Illuminate\View\View;

class HomeController extends Controller
{
    /**
     * The home page reads the application window and cap from the current
     * cohort, so the call to action follows the real dates.
     */
    public function __invoke(): View
    {
        $cohort = Cohort::current();
        $state = 'unscheduled';

        if ($cohort?->application_opens_at !== null) {
            $state = match (true) {
                $cohort->application_opens_at->isFuture() => 'upcoming',
                $cohort->isApplicationWindowOpen() && ! $cohort->isApplicationCapReached() => 'open',
                default => 'closed',
            };
        }

        return view('home', ['cohort' => $cohort, 'applicationState' => $state]);
    }
}
