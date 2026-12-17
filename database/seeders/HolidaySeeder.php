<?php

namespace Database\Seeders;

use App\Models\Holiday;
use Illuminate\Database\Seeder;

/**
 * National holidays of Ecuador, for every company. The fixed ones repeat
 * every year; Carnival and Good Friday depend on Easter, so each year is
 * its own record.
 *
 * The Government moves some holidays by decree (to a Monday or a Friday,
 * with "bridge" days): those changes are registered from the holidays page
 * each year, checking the official decree. It can be run again.
 */
class HolidaySeeder extends Seeder
{
    /**
     * Holidays that repeat every year: month-day => name.
     */
    private const REPEATED = [
        '01-01' => 'Año Nuevo',
        '05-01' => 'Día del Trabajo',
        '05-24' => 'Batalla de Pichincha',
        '08-10' => 'Primer Grito de Independencia',
        '10-09' => 'Independencia de Guayaquil',
        '11-02' => 'Día de los Difuntos',
        '11-03' => 'Independencia de Cuenca',
        '12-25' => 'Navidad',
    ];

    /**
     * Holidays that depend on Easter: date => name.
     */
    private const MOVABLE = [
        '2026-02-16' => 'Carnaval',
        '2026-02-17' => 'Carnaval',
        '2026-04-03' => 'Viernes Santo',
        '2027-02-08' => 'Carnaval',
        '2027-02-09' => 'Carnaval',
        '2027-03-26' => 'Viernes Santo',
    ];

    /**
     * First year of the repeated holidays.
     */
    private const SINCE = 2020;

    public function run(): void
    {
        foreach (self::REPEATED as $monthDay => $name) {
            $this->save(self::SINCE."-{$monthDay}", $name, once: false);
        }

        foreach (self::MOVABLE as $date => $name) {
            $this->save($date, $name, once: true);
        }
    }

    /**
     * Creates or updates the holiday of every company on that date, found
     * by the day whatever time the database keeps with it.
     */
    private function save(string $date, string $name, bool $once): void
    {
        $holiday = Holiday::query()->whereNull('company_id')->whereDate('date', $date)->first() ?? new Holiday;

        $holiday->fill(['date' => $date, 'name' => $name, 'once' => $once, 'company_id' => null])->save();
    }
}
