import type {
    HazardConsequence,
    HazardRiskLevel,
    Probability,
} from '@/types';

export const probabilities: Probability[] = ['low', 'medium', 'high'];

export const consequences: HazardConsequence[] = [
    'slightly_harmful',
    'harmful',
    'extremely_harmful',
];

export const riskLevels: HazardRiskLevel[] = [
    'trivial',
    'tolerable',
    'moderate',
    'important',
    'intolerable',
];

/**
 * Level of the INSHT table, as HazardRiskLevel::assess() computes it on the
 * server: each step of probability or consequence raises the level by one.
 * Only a preview; the server stores the level.
 */
export function assessRisk(
    probability: Probability,
    consequence: HazardConsequence,
): HazardRiskLevel {
    return riskLevels[
        probabilities.indexOf(probability) + consequences.indexOf(consequence)
    ];
}

/** Background and text of each level, from green to red. */
export const riskLevelClasses: Record<HazardRiskLevel, string> = {
    trivial:
        'bg-emerald-100 text-emerald-900 dark:bg-emerald-950 dark:text-emerald-200',
    tolerable: 'bg-lime-100 text-lime-900 dark:bg-lime-950 dark:text-lime-200',
    moderate:
        'bg-amber-100 text-amber-900 dark:bg-amber-950 dark:text-amber-200',
    important:
        'bg-orange-200 text-orange-950 dark:bg-orange-950 dark:text-orange-200',
    intolerable: 'bg-red-200 text-red-950 dark:bg-red-950 dark:text-red-200',
};
