<?php

namespace App\Enums;

/**
 * Level of risk of a hazard in the general method of the INSHT: it follows
 * from the probability and the consequence. Not to be confused with
 * RiskLevel, the risk of the economic activity (CIIU).
 */
enum HazardRiskLevel: string
{
    case TRIVIAL = 'trivial';
    case TOLERABLE = 'tolerable';
    case MODERATE = 'moderate';
    case IMPORTANT = 'important';
    case INTOLERABLE = 'intolerable';

    /**
     * The level of the INSHT table:
     *
     *            | Ligeramente dañino | Dañino      | Extremadamente dañino
     *   Baja     | Trivial            | Tolerable   | Moderado
     *   Media    | Tolerable          | Moderado    | Importante
     *   Alta     | Moderado           | Importante  | Intolerable
     */
    public static function assess(Probability $probability, HazardConsequence $consequence): self
    {
        $score = array_search($probability, Probability::cases(), true)
            + array_search($consequence, HazardConsequence::cases(), true);

        return self::cases()[$score];
    }

    public function label(): string
    {
        return match ($this) {
            HazardRiskLevel::TRIVIAL => 'Trivial',
            HazardRiskLevel::TOLERABLE => 'Tolerable',
            HazardRiskLevel::MODERATE => 'Moderado',
            HazardRiskLevel::IMPORTANT => 'Importante',
            HazardRiskLevel::INTOLERABLE => 'Intolerable',
        };
    }

    /**
     * What the INSHT method asks for at this level.
     */
    public function action(): string
    {
        return match ($this) {
            HazardRiskLevel::TRIVIAL => 'No se requiere acción específica.',
            HazardRiskLevel::TOLERABLE => 'No se necesita mejorar la acción preventiva, pero hay que comprobar periódicamente que se mantiene la eficacia de los controles.',
            HazardRiskLevel::MODERATE => 'Hay que reducir el riesgo en un período determinado.',
            HazardRiskLevel::IMPORTANT => 'No debe comenzarse el trabajo hasta reducir el riesgo; si ya se está realizando, hay que remediarlo en un tiempo inferior al de los riesgos moderados.',
            HazardRiskLevel::INTOLERABLE => 'No debe comenzar ni continuar el trabajo hasta reducir el riesgo. Si no es posible, hay que prohibir el trabajo.',
        };
    }

    /**
     * @return list<array{value: string, label: string, action: string}>
     */
    public static function options(): array
    {
        return array_map(fn (HazardRiskLevel $level) => [
            'value' => $level->value,
            'label' => $level->label(),
            'action' => $level->action(),
        ], self::cases());
    }
}
