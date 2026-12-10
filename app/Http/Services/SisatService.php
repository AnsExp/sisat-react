<?php

namespace App\Http\Services;

use App\Http\Services\Sisat\StoresActivityResult;
use App\Models\Company;
use App\Models\SisatActivity;
use App\Models\SisatModule;
use App\Models\SisatResult;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class SisatService
{
    /**
     * Stores the result of the activity with its own class,
     * App\Http\Services\Sisat\{Module}\{Activity}. Not found when the activity has none.
     *
     * @param  array<string, mixed>  $validated
     */
    public function store(Company $company, SisatModule $module, SisatActivity $activity, array $validated): SisatResult
    {
        $class = 'App\\Http\\Services\\Sisat\\'.Str::pascal($module->slug).'\\'.Str::pascal($activity->slug);

        abort_unless(class_exists($class) && is_subclass_of($class, StoresActivityResult::class), 404);

        /** @var StoresActivityResult $storer */
        $storer = app($class);

        return DB::transaction(fn (): SisatResult => $storer->store($company, $module, $activity, $validated));
    }
}
