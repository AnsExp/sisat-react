/** A day without work (HolidayResource). */
export type Holiday = {
    id: number;
    name: string;
    /** Date it was registered with, YYYY-MM-DD. */
    date: string;
    /** Only that date; otherwise it repeats every year. */
    once: boolean;
    /** For every company; otherwise only for the current one. */
    global: boolean;
};

/** A holiday in the list of a year. */
export type HolidayInYear = Holiday & {
    /** Day it falls in the year shown, YYYY-MM-DD. */
    occurs_on: string;
    /** Whether the user can edit and delete it. */
    can_manage: boolean;
};
