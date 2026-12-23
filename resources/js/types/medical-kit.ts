/** A medication the company keeps, in one presentation. */
export type MedicalKit = {
    id: number;
    medication: string;
    presentation: string;
    unit: string;
    min_stock: number;
    stock: number;
    is_low_stock: boolean;
};

export type MedicalKitMovementType = 'income' | 'discharge' | 'adjustment';

/** A line of the kardex. */
export type MedicalKitMovement = {
    id: number;
    type: MedicalKitMovementType;
    type_label: string;
    /** Positive comes in, negative goes out. */
    quantity: number;
    /** Stock left after the movement. */
    balance: number;
    notes: string | null;
    user: string | null;
    created_at: string | null;
};

export type MedicalKitFilters = {
    search: string | null;
    low_stock: boolean;
};
