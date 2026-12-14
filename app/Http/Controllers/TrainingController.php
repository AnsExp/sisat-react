<?php

namespace App\Http\Controllers;

use App\Models\SisatActivity;
use App\Models\SisatModule;

class TrainingController extends Controller
{
    /**
     * Handle the incoming request.
     */
    public function __invoke()
    {
        $module = SisatModule::findBySlug('communication-training');
        $activity = SisatActivity::findBySlug('health-safety-training');

        return to_route('sisat.activity', [$module, $activity]);
    }
}
