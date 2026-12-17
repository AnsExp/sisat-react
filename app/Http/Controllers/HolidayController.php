<?php

namespace App\Http\Controllers;

use App\Http\Requests\HolidayRequest;
use App\Http\Resources\HolidayResource;
use App\Http\Services\HolidayService;
use App\Models\Company;
use App\Models\Holiday;
use App\Support\CurrentCompany;
use Illuminate\Http\Request;
use Inertia\Inertia;

/**
 * Holidays of the current company: those of every company, read only, and
 * its own, which it manages.
 */
class HolidayController extends Controller
{
    /** Years the list can show around the current one. */
    private const YEARS_AROUND = 5;

    public function __construct(private HolidayService $service) {}

    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $company = CurrentCompany::get($request);
        $thisYear = today()->year;
        $year = $request->integer('year', $thisYear);

        if (abs($year - $thisYear) > self::YEARS_AROUND) {
            $year = $thisYear;
        }

        return Inertia::render('holidays/index', [
            'year' => $year,
            'years' => range($thisYear - self::YEARS_AROUND, $thisYear + self::YEARS_AROUND),
            'holidays' => $this->service->inYear($company, $year)
                ->map(fn (array $item) => [
                    ...HolidayResource::make($item['holiday'])->resolve(),
                    'occurs_on' => $item['date'],
                    'can_manage' => $this->service->canManage($item['holiday'], $company),
                ])
                ->all(),
        ]);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(HolidayRequest $request)
    {
        $holiday = $this->service->store($request, CurrentCompany::get($request));

        Inertia::flash('toast', ['type' => 'success', 'message' => "Día festivo {$holiday->name} registrado."]);

        return to_route('holidays.index', ['year' => $holiday->date->year]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(HolidayRequest $request, Holiday $holiday)
    {
        $company = $this->authorizeHoliday($request, $holiday);
        $holiday = $this->service->update($request, $holiday, $company);

        Inertia::flash('toast', ['type' => 'success', 'message' => "Día festivo {$holiday->name} actualizado."]);

        return to_route('holidays.index', ['year' => $holiday->date->year]);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Request $request, Holiday $holiday)
    {
        $this->authorizeHoliday($request, $holiday);
        $holiday->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => "Día festivo {$holiday->name} eliminado."]);

        return back();
    }

    /**
     * A holiday of another company does not exist for this one; one of every
     * company exists, but it is not changed from here.
     */
    private function authorizeHoliday(Request $request, Holiday $holiday): Company
    {
        $company = CurrentCompany::get($request);

        abort_unless($holiday->isGlobal() || $holiday->company_id === $company?->id, 404);
        abort_unless($this->service->canManage($holiday, $company), 403);

        return $company;
    }
}
