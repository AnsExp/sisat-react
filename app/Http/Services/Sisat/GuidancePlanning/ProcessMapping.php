<?php

namespace App\Http\Services\Sisat\GuidancePlanning;

use App\Http\Services\Sisat\StoresActivityResult;
use App\Models\Company;
use App\Models\SisatActivity;
use App\Models\SisatModule;
use App\Models\SisatResult;
use Illuminate\Http\UploadedFile;

class ProcessMapping implements StoresActivityResult
{
    public function store(Company $company, SisatModule $module, SisatActivity $activity, array $validated): SisatResult
    {
        if ($validated['step'] === 'store') {
            return $activity->results()->create([
                'company_id' => $company->id,
                'data' => [
                    'name' => $validated['name'],
                    'process_map' => null,
                ],
            ]);
        } elseif ($validated['step'] === 'map') {
            /**
             * @var UploadedFile
             */
            $document = $validated['document'];
            $result = SisatResult::find($validated['result']['id']);

            $data = $result->data;

            $processMap = store_document($document, $company);
            $data['process_map'] = $processMap->reference();

            $result->data = $data;
            $result->save();

            $result->documents()->attach($processMap);

            return $result;
        } elseif ($validated['step'] === 'delete') {
            $result = $activity->results()
                ->where('company_id', $company->id)
                ->findOrFail($validated['result']['id']);

            $result->delete();

            return $result;
        }

        return SisatResult::make();
    }
}
