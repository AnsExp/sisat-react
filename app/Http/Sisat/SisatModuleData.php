<?php

namespace App\Http\Sisat;

use App\Http\Resources\CompanyResource;
use App\Http\Resources\SisatModuleResource;
use App\Models\Company;
use App\Models\SisatModule;
use Illuminate\Support\Str;

final class SisatModuleData
{
    /**
     * Props of the page of a module: the company and the module with its
     * activities, plus the data of its own class, App\Http\Sisat\{Module},
     * which takes precedence.
     *
     * @return array<string, mixed>
     */
    public static function data(Company $company, SisatModule $module): array
    {
        $base = [
            'company' => CompanyResource::make($company)->resolve(),
            'module' => SisatModuleResource::make(
                $module->load(['activities' => fn ($query) => $query->orderBy('id')])
            )->resolve(),
        ];

        $class = 'App\\Http\\Sisat\\'.Str::pascal($module->slug);

        if (! class_exists($class) || ! is_subclass_of($class, ModuleData::class)) {
            return $base;
        }

        /** @var ModuleData $moduleData */
        $moduleData = app($class);

        return array_merge($base, $moduleData->data($company, $module));
    }
}
