import type { ChartConfig } from '@/components/ui/chart';

/**
 * Colors of the absences dashboard, checked with the dataviz palette
 * validator (light and dark surfaces). Two categories: days lost by medical
 * cause and by any other cause. The orange is below 3:1 on the light
 * surface, so the charts carry value labels and the numbers are also in
 * tables.
 */
export const absenceColors = {
    medical_days: {
        label: 'Causa médica',
        theme: { light: '#338ced', dark: '#519ced' },
    },
    other_days: {
        label: 'Otras causas',
        theme: { light: '#f47230', dark: '#e76624' },
    },
} satisfies ChartConfig;
