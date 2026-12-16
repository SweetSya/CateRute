export function useFormatter() {
    function formatCurrency(
        amount: number | string | null | undefined,
    ): string {
        const numeric = Number(amount ?? 0);

        if (Number.isNaN(numeric)) {
            return 'Rp 0';
        }

        return `Rp ${new Intl.NumberFormat('id-ID').format(numeric)}`;
    }

    function formatNumber(value: number | string | null | undefined): string {
        const numeric = Number(value ?? 0);

        if (Number.isNaN(numeric)) {
            return '0';
        }

        return new Intl.NumberFormat('id-ID').format(numeric);
    }

    function formatDate(dateString: string | null | undefined): string {
        if (!dateString) {
            return '-';
        }

        const parsed = new Date(dateString);

        if (Number.isNaN(parsed.getTime())) {
            return dateString;
        }

        return new Intl.DateTimeFormat('id-ID', {
            day: '2-digit',
            month: 'short',
            year: 'numeric',
        }).format(parsed);
    }

    function normalizeWhatsAppPhone(phone: string): string {
        const digits = phone.replace(/\D/g, '');

        if (digits.startsWith('0')) {
            return `62${digits.slice(1)}`;
        }

        return digits;
    }

    function buildWhatsAppUrl(phone: string, message?: string): string {
        const normalized = normalizeWhatsAppPhone(phone);
        const query = message ? `?text=${encodeURIComponent(message)}` : '';

        return `https://wa.me/${normalized}${query}`;
    }

    return {
        formatCurrency,
        formatNumber,
        formatDate,
        normalizeWhatsAppPhone,
        buildWhatsAppUrl,
    };
}
