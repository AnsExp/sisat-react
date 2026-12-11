/** A field of the record of an employee, as the board configures it. */
export type WorkerField = {
    key: string;
    label: string;
    type: 'date' | 'select';
    /** Options of a select field. */
    options: string[];
};

/** Tone of a state: "ok" is the one that complies. */
export type WorkerStateTone = 'ok' | 'warn' | 'bad';

export type WorkerState = {
    key: string;
    label: string;
    tone: WorkerStateTone;
};

/** Configuration of the board (config/sisat_boards.php). */
export type WorkersBoardConfig = {
    /** Text of the button that registers a record: "Registrar comunicación". */
    action: string;
    /** Health data only the health professionals of the SISAT can see. */
    confidential: boolean;
    /**
     * Name of the population when the list is only the registered employees
     * ("Ingresos del período"); null when it is the whole payroll.
     */
    population: string | null;
    fields: WorkerField[];
    /** The first state is the one that complies. */
    states: WorkerState[];
};

/** Current record of an employee. */
export type WorkerRecord = {
    id: number;
    state: string;
    date: string;
    fields: Record<string, string | null>;
    notes: string | null;
    document: { filename: string; sha256: string } | null;
    /** How many previous records it replaced. */
    history_count: number;
};

/** A row of the board: an employee and its record, if any. */
export type WorkerRow = {
    employee: {
        id: number;
        full_name: string;
        /** Masked id card. */
        id_card: string;
        position: string | null;
        workspace: string | null;
    };
    record: WorkerRecord | null;
};

export type WorkersFilters = {
    /** "all", "none" (without a record) or a state key. */
    filter: string;
    search: string;
};

/** An employee that a record can be registered for. */
export type WorkerOption = {
    id: number;
    full_name: string;
};
