export type ValidationErrors = Record<string, string[]>;

export type ApiMeta = {
    current_page?: number;
    last_page?: number;
    per_page?: number;
    total?: number;
    [key: string]: unknown;
};

export type ApiResponse<TData = unknown> = {
    message: string;
    data: TData;
    meta?: ApiMeta;
};

export type ApiErrorResponse = {
    message: string;
    errors?: ValidationErrors;
};

export type SelectOption<TValue extends string | number = string | number> = {
    label: string;
    value: TValue;
    description?: string;
    disabled?: boolean;
};
