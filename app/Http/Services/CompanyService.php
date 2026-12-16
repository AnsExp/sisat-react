<?php

namespace App\Http\Services;

use App\Models\CIIU;
use App\Models\Company;
use DB;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * @mixin CIIU
 */
class CompanyService
{
    public function store(Request $request): Company
    {
        return DB::transaction(function () use ($request) {
            $ciiu = CIIU::findByCode($request->input('ciiu.code'));

            $company = Company::create([
                'name' => $request->input('name'),
                'email' => $request->input('email'),
                'ruc' => $request->input('ruc'),
                'ciiu_id' => $ciiu->id,
                'address' => $request->input('address'),
                'slug' => $this->uniqueSlug($request->input('name')),
            ]);

            $this->saveCeo($company, $request);

            return $company;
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
                'slug' => $this->uniqueSlug($request->input('name'), $company),
            ]);

            $this->saveCeo($company, $request);

            return $company;
        });
    }

    /**
     * A company with workers or SISAT results is not deleted: the deletion
     * cascades to that information. The last company is kept too, because
     * without one no user can enter the system.
     *
     * @throws ValidationException
     */
    public function destroy(Company $company): void
    {
        if ($company->employees()->exists() || $company->sisatResults()->exists()) {
            throw ValidationException::withMessages([
                'company' => "La empresa {$company->name} tiene trabajadores o resultados SISAT registrados y no se puede eliminar.",
            ]);
        }

        if (Company::query()->whereKeyNot($company->id)->doesntExist()) {
            throw ValidationException::withMessages([
                'company' => 'No se puede eliminar la única empresa del sistema.',
            ]);
        }

        DB::transaction(function () use ($company) {
            $company->delete();
        });
    }

    /**
     * Stores the legal representative in the company metadata (key "ceo").
     */
    private function saveCeo(Company $company, Request $request): void
    {
        $ceo = $request->input('ceo', []);

        $company->metadata()->updateOrCreate(['key' => Company::CEO_KEY], ['value' => [
            'full_name' => Str::squish($ceo['full_name']),
            'id_card' => trim($ceo['id_card']),
            'position' => Str::squish($ceo['position']),
            'email' => $ceo['email'] ?? null,
            'phone' => $ceo['phone'] ?? null,
            'appointed_at' => $ceo['appointed_at'] ?? null,
        ]]);
    }

    /**
     * The slug of the name, with a number when another company already
     * uses it. The company being updated keeps its own slug.
     */
    private function uniqueSlug(string $name, ?Company $ignoredCompany = null): string
    {
        $baseSlug = Str::slug($name);
        $slug = $baseSlug;
        $suffix = 2;

        while (Company::where('slug', $slug)->when($ignoredCompany, fn ($query) => $query->whereKeyNot($ignoredCompany->id))->exists()) {
            $slug = "{$baseSlug}-{$suffix}";
            $suffix++;
        }

        return $slug;
    }
}
