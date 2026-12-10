<?php

namespace App\Http\Services;

use App\Models\CIIU;
use App\Models\Company;
use DB;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * @mixin CIIU
 */
class CompanyService
{
    public function store(Request $request): Company
    {
        return DB::transaction(function () use ($request) {
            $ciiu = CIIU::findByCode($request->input('ciiu.code'));

            return Company::create([
                'name' => $request->input('name'),
                'email' => $request->input('email'),
                'ruc' => $request->input('ruc'),
                'ciiu_id' => $ciiu->id,
                'address' => $request->input('address'),
                'slug' => $this->uniqueSlug($request->input('name')),
            ]);
        });
    }

    public function update(Request $request, Company $company): Company
    {
        return DB::transaction(function () use ($request, $company) {
            $ciiu = CIIU::findByCode($request->input('ciiu.code'));

            $company->update([
                'name' => $request->input('name'),
                'email' => $request->input('email'),
                'ruc' => $request->input('ruc'),
                'ciiu_id' => $ciiu->id,
                'address' => $request->input('address'),
                'slug' => $this->uniqueSlug($request->input('name')),
            ]);

            return $company;
        });
    }

    private function uniqueSlug(string $name): string
    {
        $baseSlug = Str::slug($name);
        $slug = $baseSlug;
        $suffix = 2;

        while (Company::where('slug', $slug)->exists()) {
            $slug = "{$baseSlug}-{$suffix}";
            $suffix++;
        }

        return $slug;
    }
}
