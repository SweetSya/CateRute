import { ref } from 'vue';
import type { ApiErrorResponse, ApiResponse, ValidationErrors } from '@/types';
import { useToast } from '@/composables/useToast';

export type ApiRequestOptions = {
    method?: 'GET' | 'POST' | 'PUT' | 'PATCH' | 'DELETE';
    body?: Record<string, unknown> | FormData;
    query?: Record<string, string | number | boolean | null | undefined>;
    silentError?: boolean;
    successToast?: string;
    signal?: AbortSignal;
};

function readXsrfToken(): string | null {
    if (typeof document === 'undefined') {
        return null;
    }

    const match = document.cookie.match(/(?:^|;\s*)XSRF-TOKEN=([^;]*)/);

    return match?.[1] ? decodeURIComponent(match[1]) : null;
}

function buildUrl(
    url: string,
    query?: Record<string, string | number | boolean | null | undefined>,
): string {
    if (!query) {
        return url;
    }

    const params = new URLSearchParams();

    for (const [key, value] of Object.entries(query)) {
        if (value !== null && value !== undefined && value !== '') {
            params.set(key, String(value));
        }
    }

    const qs = params.toString();

    if (qs === '') {
        return url;
    }

    return url.includes('?') ? `${url}&${qs}` : `${url}?${qs}`;
}

export function useApi() {
    const loading = ref(false);
    const errors = ref<ValidationErrors>({});
    const errorMessage = ref<string | null>(null);
    const toast = useToast();

    function clearErrors(): void {
        errors.value = {};
        errorMessage.value = null;
    }

    function getError(field: string): string | null {
        const list = errors.value[field];

        return list && list.length > 0 ? (list[0] ?? null) : null;
    }

    async function request<TData = unknown>(
        url: string,
        options: ApiRequestOptions = {},
    ): Promise<ApiResponse<TData>> {
        loading.value = true;
        clearErrors();

        const method = options.method ?? 'GET';
        const isFormData = options.body instanceof FormData;
        const headers: Record<string, string> = {
            Accept: 'application/json',
            'X-Requested-With': 'XMLHttpRequest',
        };

        if (!isFormData && options.body !== undefined) {
            headers['Content-Type'] = 'application/json';
        }

        const xsrfToken = readXsrfToken();

        if (xsrfToken) {
            headers['X-XSRF-TOKEN'] = xsrfToken;
        }

        const requestBody: BodyInit | undefined =
            options.body === undefined
                ? undefined
                : options.body instanceof FormData
                  ? options.body
                  : JSON.stringify(options.body);

        try {
            const response = await fetch(buildUrl(url, options.query), {
                method,
                headers,
                credentials: 'same-origin',
                signal: options.signal,
                body: requestBody,
            });

            const payload = (await response.json().catch(() => ({
                message:
                    response.statusText || 'Terjadi kesalahan pada server.',
            }))) as ApiResponse<TData> & ApiErrorResponse;

            if (!response.ok) {
                errorMessage.value =
                    payload.message ?? 'Permintaan gagal diproses.';

                if (payload.errors) {
                    errors.value = payload.errors;
                }

                if (!options.silentError) {
                    toast.error(errorMessage.value);
                }

                throw payload;
            }

            if (options.successToast) {
                toast.success(options.successToast);
            }

            return payload;
        } finally {
            loading.value = false;
        }
    }

    return {
        loading,
        errors,
        errorMessage,
        clearErrors,
        getError,
        request,
    };
}
