<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * The application moved from UTC to America/Guayaquil (always UTC-5, without
 * daylight saving). The columns have no time zone, so the moments already
 * stored are converted, or they would be read five hours ahead.
 *
 * Plain dates are left alone, or they would move to the previous day: the
 * columns not listed here (hired_at, fired_at...) and any value at exactly
 * 00:00:00, which is how the records dated by hand are stored.
 */
return new class extends Migration
{
    private const COLUMNS = [
        'created_at',
        'updated_at',
        'deleted_at',
        'email_verified_at',
        'two_factor_confirmed_at',
        'failed_at',
    ];

    public function up(): void
    {
        $this->shift('-5 hours');
    }

    public function down(): void
    {
        $this->shift('+5 hours');
    }

    private function shift(string $interval): void
    {
        $sqlite = DB::getDriverName() === 'sqlite';

        foreach (Schema::getTableListing(Schema::getCurrentSchemaName(), schemaQualified: false) as $table) {
            foreach (Schema::getColumns($table) as $column) {
                $name = $column['name'];

                // The jobs tables keep created_at as a Unix time, which has no zone.
                if (! in_array($name, self::COLUMNS, true) || ! preg_match('/timestamp|datetime/', $column['type_name'])) {
                    continue;
                }

                [$isMoment, $shifted] = $sqlite
                    ? ["time(\"{$name}\") <> '00:00:00'", "datetime(\"{$name}\", '{$interval}')"]
                    : ["\"{$name}\"::time <> '00:00:00'", "\"{$name}\" + interval '{$interval}'"];

                DB::table($table)->whereRaw($isMoment)->update([$name => DB::raw($shifted)]);
            }
        }
    }
};
