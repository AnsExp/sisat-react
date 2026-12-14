<?php

namespace App\Http\Controllers;

use App\Models\SisatActivity;
use App\Models\SisatModule;

class EPPController extends Controller
{
    /**
     * Handle the incoming request.
     */
    public function __invoke()
    {
        $module = SisatModule::findBySlug('information-analysis');
        $activity = SisatActivity::findBySlug('ppe-efficiency-evaluation');

        return to_route('sisat.activity', [$module, $activity]);
    }
}
