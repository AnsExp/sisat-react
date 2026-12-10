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

            $storage = storage();
            $sha256 = sha256($document->getContent());
            $storage->put(
                "{$sha256}.{$document->getClientOriginalExtension()}",
                $document->getContent()
            );

            $data = $result->data;

            $data['process_map'] = [
                'filename' => $document->getClientOriginalName(),
                'filepath' => "{$sha256}.{$document->getClientOriginalExtension()}",
                'sha256' => $sha256,
            ];

            $result->data = $data;
            $result->save();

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
