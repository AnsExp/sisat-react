<?php

namespace App\Http\Sisat;

use App\Models\Company;
use App\Models\SisatModule;
use Illuminate\Support\Str;

final class SisatModuleData
{
    public static function data(Company $company, SisatModule $module)
    {
        $moduleClass = Str::pascal($module->slug);
        $class = "App\\Http\\Sisat\\{$moduleClass}";

        if (! class_exists($class)) {
            return [];
        }

        $moduleData = new $class;

        if ($moduleData instanceof ModuleData) {
            return $moduleData->data($company, $module);
        }

        return [];
    }
}
