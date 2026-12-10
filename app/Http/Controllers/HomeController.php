<?php

namespace App\Http\Controllers;

use App\Models\Application;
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
            $submitted = Application::query()
                ->where('cohort_id', $cohort->id)
                ->where('status', Application::STATUS_SUBMITTED)
                ->count();

            $state = match (true) {
                $cohort->application_opens_at->isFuture() => 'upcoming',
                $cohort->isApplicationWindowOpen() && $submitted < $cohort->application_cap => 'open',
                default => 'closed',
            };
        }

        return view('home', ['cohort' => $cohort, 'applicationState' => $state]);
    }
}
