<?php

/**
 * Classes of the test activities of the "prueba-resultados" module, resolved by
 * the SISAT conventions from their slugs:
 *
 * - "prueba-con-servicio": rules and a class that stores its result.
 * - "prueba-sin-servicio": rules only.
 */

namespace App\Http\Requests\Sisat\PruebaResultados {

    use App\Http\Requests\Sisat\SisatRules;
    use App\Models\Company;
    use App\Models\SisatActivity;
    use App\Models\SisatModule;

    class PruebaConServicio implements SisatRules
    {
        public function rules(Company $company, SisatModule $module, SisatActivity $activity): array
        {
            return ['score' => ['required', 'integer', 'between:0,100']];
        }
    }

    class PruebaSinServicio extends PruebaConServicio {}
}

namespace App\Http\Service\Sisat\PruebaResultados {

    use App\Http\Service\Sisat\StoresActivityResult;
    use App\Models\Company;
    use App\Models\SisatActivity;
    use App\Models\SisatModule;
    use App\Models\SisatResult;

    class PruebaConServicio implements StoresActivityResult
    {
        public function store(Company $company, SisatModule $module, SisatActivity $activity, array $validated): SisatResult
        {
            return SisatResult::forceCreate([
                'company_id' => $company->id,
                'sisat_activity_id' => $activity->id,
                'data' => $validated,
            ]);
        }
    }
}
