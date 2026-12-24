import type { HazardConsequence, HazardRiskLevel, Probability } from '@/types';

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
    trivial: 'bg-risk-trivial text-risk-foreground',
    tolerable: 'bg-risk-tolerable text-risk-foreground',
    moderate: 'bg-risk-moderate text-risk-foreground',
    important: 'bg-risk-important text-risk-foreground',
    intolerable: 'bg-risk-intolerable text-risk-foreground',
};
