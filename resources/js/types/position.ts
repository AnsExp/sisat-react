import type { Employee } from './employee';
import type { Workspace } from './workspace';

export type Position = {
    id: number;
    name: string;
    workspace_id: number;
    workspace?: Workspace;
    employees?: Employee[];
    employees_count?: number;
    created_at: string | null;
    updated_at: string | null;
};
