<?php

namespace App\Http\Services;

use App\Models\DispensaryCare;
use App\Models\Employee;
use App\Models\MedicalKit;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Writes the cares of the dispensary together with their vital signs and the
 * medications handed out, which leave the stock of the medical kit.
 */
class DispensaryCareService
{
    public function __construct(private MedicalKitService $kits) {}

    /**
     * @param  array<string, mixed>  $attributes
     * @param  array<string, mixed>  $vitalSigns
     * @param  list<array{medical_kit_id: int, quantity: int}>  $medications
     */
    public function store(Employee $employee, array $attributes, array $vitalSigns, array $medications = [], ?User $user = null): DispensaryCare
    {
        return DB::transaction(function () use ($employee, $attributes, $vitalSigns, $medications, $user) {
            $care = $employee->dispensaryCares()->create([
                ...$attributes,
                'medications' => $this->snapshot($employee, $medications),
                'vital_signs_id' => $employee->vitalSigns()->create(['data' => $vitalSigns])->id,
            ]);

            $this->moveStock($care, [], $medications, "Atención del dispensario #{$care->id}", $user);

            return $care;
        });
    }

    /**
     * Only the difference with what was already handed out moves the stock.
     *
     * @param  array<string, mixed>  $attributes
     * @param  array<string, mixed>  $vitalSigns
     * @param  list<array{medical_kit_id: int, quantity: int}>  $medications
     */
    public function update(DispensaryCare $care, array $attributes, array $vitalSigns, array $medications = [], ?User $user = null): void
    {
        DB::transaction(function () use ($care, $attributes, $vitalSigns, $medications, $user) {
            $handedOut = $this->lockedMedications($care);

            $care->update([
                ...$attributes,
                'medications' => $this->snapshot($care->employee, $medications, $handedOut),
            ]);
            $care->vitalSigns->update(['data' => $vitalSigns]);

            $this->moveStock($care, $handedOut, $medications, "Corrección de la atención del dispensario #{$care->id}", $user);
        });
    }

    /**
     * What was handed out goes back to the stock. The care goes before its
     * vital signs: deleting them would delete it in the database, without
     * leaving a trace in the audit log.
     */
    public function destroy(DispensaryCare $care, ?User $user = null): void
    {
        DB::transaction(function () use ($care, $user) {
            $this->moveStock($care, $this->lockedMedications($care), [], "Eliminación de la atención del dispensario #{$care->id}", $user);

            $vitalSigns = $care->vitalSigns;

            $care->delete();
            $vitalSigns->delete();
        });
    }

    /**
     * What the care handed out, read with the care locked so two changes at
     * once can not return the same units twice.
     *
     * @return list<array{medical_kit_id: int, medication: string, presentation: string, unit: string, quantity: int}>
     */
    private function lockedMedications(DispensaryCare $care): array
    {
        return DispensaryCare::query()->lockForUpdate()->findOrFail($care->id)->medications ?? [];
    }

    /**
     * Copy of the medications as they are now; those the care already had
     * keep the names they were handed out with.
     *
     * @param  list<array{medical_kit_id: int, quantity: int}>  $medications
     * @param  list<array<string, mixed>>  $handedOut
     * @return list<array{medical_kit_id: int, medication: string, presentation: string, unit: string, quantity: int}>|null
     */
    private function snapshot(Employee $employee, array $medications, array $handedOut = []): ?array
    {
        if ($medications === []) {
            return null;
        }

        $previous = collect($handedOut)->keyBy('medical_kit_id');
        $kits = $this->companyKits($employee, collect($medications)->pluck('medical_kit_id'));

        return array_map(function (array $item) use ($previous, $kits) {
            $id = $item['medical_kit_id'];
            $source = $previous->get($id) ?? $kits->findOrFail($id)->only(['medication', 'presentation', 'unit']);

            return [
                'medical_kit_id' => $id,
                'medication' => $source['medication'],
                'presentation' => $source['presentation'],
                'unit' => $source['unit'],
                'quantity' => $item['quantity'],
            ];
        }, $medications);
    }

    /**
     * Takes out or gives back the difference of each medication. The notes
     * never name the employee: the kardex is read by who can not see cares.
     *
     * @param  list<array<string, mixed>>  $before
     * @param  list<array{medical_kit_id: int, quantity: int}>  $after
     */
    private function moveStock(DispensaryCare $care, array $before, array $after, string $notes, ?User $user): void
    {
        $old = array_column($before, 'quantity', 'medical_kit_id');
        $new = array_column($after, 'quantity', 'medical_kit_id');
        $positions = array_flip(array_column($after, 'medical_kit_id'));

        // Always in the same order, so two cares at once do not block each other.
        $kits = $this->companyKits($care->employee, collect([...array_keys($old), ...array_keys($new)]))->sortBy('id');

        foreach ($kits as $kit) {
            $difference = ($new[$kit->id] ?? 0) - ($old[$kit->id] ?? 0);

            if ($difference > 0) {
                $this->kits->discharge($kit, $difference, $notes, $user, "medications.{$positions[$kit->id]}.quantity");
            } elseif ($difference < 0) {
                $this->kits->giveBack($kit, -$difference, $notes, $user);
            }
        }
    }

    /**
     * @param  Collection<int, int>  $ids
     * @return \Illuminate\Database\Eloquent\Collection<int, MedicalKit>
     */
    private function companyKits(Employee $employee, Collection $ids): \Illuminate\Database\Eloquent\Collection
    {
        return MedicalKit::query()
            ->where('company_id', $employee->company_id)
            ->whereKey($ids->unique()->all())
            ->get();
    }
}
