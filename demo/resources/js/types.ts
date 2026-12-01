interface Link {
    name: string;
    url: string;
}

export interface Result {
    id: number;
    body: string;
    /** Only semantic results have it. */
    similarity: number | null;
    customer: Link;
    opportunity: Link | null;
}
