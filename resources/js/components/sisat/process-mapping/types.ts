/** Document with the map of a process. */
export type ProcessMap = {
    filename: string;
    sha256: string;
};

/** A process of the company registered in the "process mapping" activity. */
export type MappedProcess = {
    id: number;
    name: string;
    /** Null while its map has not been uploaded. */
    process_map: ProcessMap | null;
};
