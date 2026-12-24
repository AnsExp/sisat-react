<?php

namespace App\Support\Boards;

use App\Models\Company;
use App\Models\SisatActivity;
use App\Models\SisatResult;
use Illuminate\Support\Collection;
use InvalidArgumentException;

/**
 * Acceso a la configuración de los tableros genéricos (config/sisat_boards.php)
 * y utilidades comunes a todos los patrones.
 */
final class Board
{
    public static function has(SisatActivity $activity): bool
    {
        return config(self::configKey($activity)) !== null;
    }

    /**
     * The configuration is keyed by the activity slug with underscores
     * (health_safety_training), while the slugs use hyphens.
     */
    private static function configKey(SisatActivity $activity): string
    {
        return 'sisat_boards.'.str_replace('-', '_', $activity->slug);
    }

    /**
     * @return array<string, mixed>
     */
    public static function config(SisatActivity $activity, ?string $pattern = null): array
    {
        $config = config(self::configKey($activity));

        if ($config === null || ($pattern !== null && $config['pattern'] !== $pattern)) {
            throw new InvalidArgumentException("La actividad {$activity->slug} no tiene un tablero «{$pattern}» en config/sisat_boards.php.");
        }

        return $config;
    }

    /**
     * Registros de la actividad para la empresa.
     *
     * @return Collection<int, SisatResult>
     */
    public static function records(SisatActivity $activity, Company $company): Collection
    {
        return $activity->results()->where('company_id', $company->id)->get();
    }

    /**
     * Busca un registro de la actividad y la empresa, o null si no les pertenece.
     */
    public static function find(SisatActivity $activity, Company $company, ?int $id): ?SisatResult
    {
        return $id ? $activity->results()->where('company_id', $company->id)->find($id) : null;
    }

    /**
     * Firma de quién y cuándo hizo algo: ['at' => ISO8601, 'user_id' => …].
     *
     * @return array{at: string, user_id: int|null}
     */
    public static function stamp(): array
    {
        return ['at' => now()->toIso8601String(), 'user_id' => auth()->id()];
    }

    /*
    |--------------------------------------------------------------------------
    | Etapas ordenadas (patrón cases): ['clave' => 'Etiqueta', …]
    |--------------------------------------------------------------------------
    */

    /**
     * @param  array<string, string>  $stages
     */
    public static function stageIndex(array $stages, ?string $stage): ?int
    {
        $index = array_search($stage, array_keys($stages), true);

        return $index === false ? null : $index;
    }

    /**
     * @param  array<string, string>  $stages
     */
    public static function nextStage(array $stages, ?string $stage): ?string
    {
        $index = self::stageIndex($stages, $stage);

        return $index === null ? null : (array_keys($stages)[$index + 1] ?? null);
    }

    /**
     * Indica si un registro en $current ya pasó por $stage.
     *
     * @param  array<string, string>  $stages
     */
    public static function hasReached(array $stages, ?string $current, string $stage): bool
    {
        $currentIndex = self::stageIndex($stages, $current);

        return $currentIndex !== null && $currentIndex >= self::stageIndex($stages, $stage);
    }
}
