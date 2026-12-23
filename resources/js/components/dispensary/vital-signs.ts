import type { VitalSigns } from '@/types';

/** The vital signs of a care, in the order they are shown. */
export const vitalSignFields: {
    name: keyof VitalSigns;
    label: string;
    unit: string;
    placeholder: string;
    /** Attributes of its number input; the blood pressure is a text. */
    number?: { min: number; max: number; step?: number };
}[] = [
    {
        name: 'blood_pressure',
        label: 'Presión arterial',
        unit: 'mmHg',
        placeholder: '120/80',
    },
    {
        name: 'heart_rate',
        label: 'Frecuencia cardiaca',
        unit: 'lpm',
        placeholder: '72',
        number: { min: 20, max: 250 },
    },
    {
        name: 'respiratory_rate',
        label: 'Frecuencia respiratoria',
        unit: 'rpm',
        placeholder: '16',
        number: { min: 5, max: 80 },
    },
    {
        name: 'temperature',
        label: 'Temperatura',
        unit: '°C',
        placeholder: '36.5',
        number: { min: 30, max: 45, step: 0.1 },
    },
    {
        name: 'oxygen_saturation',
        label: 'Saturación de oxígeno',
        unit: '%',
        placeholder: '98',
        number: { min: 50, max: 100 },
    },
];
