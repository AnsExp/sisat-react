<?php

namespace App\Http\Services;

use App\Enums\Month;
use App\Models\Company;
use App\Models\Training;
use Illuminate\Support\Collection;

/**
 * Yearly training program of a company (SISAT 3.b). Document files are
 * evidence: removing a training removes its document records, never the
 * files.
 */
class TrainingService
{
    /**
     * Trainings of the year, by month and then in the order they were
     * programmed.
     *
     * @return Collection<int, Training>
     */
    public function inYear(Company $company, int $year): Collection
    {
        return $company->trainings()
            ->where('year', $year)
            ->with('documents')
            ->get()
            ->sortBy([
                fn (Training $a, Training $b) => $a->month->number() <=> $b->month->number(),
                fn (Training $a, Training $b) => $a->id <=> $b->id,
            ])
            ->values();
    }

    /**
     * Executed ÷ programmed until the current month of this year, from 0 to
     * 1; 0 when nothing is due yet.
     */
    public function progress(Company $company): float
    {
        $due = $company->trainings()
            ->where('year', now()->year)
            ->get()
            ->filter(fn (Training $training) => $training->isDue());

        return $due->isEmpty() ? 0.0 : $due->filter->isExecuted()->count() / $due->count();
    }

    /**
     * @param  array{activity: string, year: int, month: string, called: int}  $validated
     */
    public function store(Company $company, array $validated): Training
    {
        return $company->trainings()->create($this->program($validated));
    }

    /**
     * @param  array{activity: string, year: int, month: string, called: int}  $validated
     */
    public function update(Training $training, array $validated): Training
    {
        $training->update($this->program($validated));

        return $training;
    }

    /**
     * Registers the execution; registering it again corrects it. A new
     * evidence is added to the previous ones.
     *
     * @param  array<string, mixed>  $validated
     */
    public function execute(Training $training, array $validated): Training
    {
        $training->update([
            'executed_at' => $validated['executed_at'],
            'mode' => $validated['mode'],
            'participants' => (int) $validated['participants'],
            'evaluated' => (int) $validated['evaluated'],
            'approved' => (int) $validated['approved'],
        ]);

        if (isset($validated['document'])) {
            $training->documents()->attach(store_document($validated['document'], $training->company));
        }

        return $training;
    }

    public function destroy(Training $training): void
    {
        $training->documents()->get()->each->removeFrom($training);
        $training->delete();
    }

    /**
     * @param  array{activity: string, year: int, month: string, called: int}  $validated
     * @return array<string, mixed>
     */
    private function program(array $validated): array
    {
        return [
            'activity' => trim($validated['activity']),
            'year' => (int) $validated['year'],
            'month' => Month::from($validated['month']),
            'called' => (int) $validated['called'],
        ];
    }
}
