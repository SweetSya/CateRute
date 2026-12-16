export function useOfflineRouteCache<TData>() {
    function buildKey(kitchenId: number, userId: number, date: string): string {
        return `katerrute:courier:${kitchenId}:${userId}:${date}`;
    }

    function save(
        kitchenId: number,
        userId: number,
        date: string,
        data: TData,
    ): void {
        if (typeof window === 'undefined') {
            return;
        }

        try {
            window.localStorage.setItem(
                buildKey(kitchenId, userId, date),
                JSON.stringify({
                    saved_at: new Date().toISOString(),
                    data,
                }),
            );
        } catch {
            // Ignore storage quota errors gracefully
        }
    }

    function load(
        kitchenId: number,
        userId: number,
        date: string,
    ): { saved_at: string; data: TData } | null {
        if (typeof window === 'undefined') {
            return null;
        }

        try {
            const raw = window.localStorage.getItem(
                buildKey(kitchenId, userId, date),
            );

            if (!raw) {
                return null;
            }

            return JSON.parse(raw) as { saved_at: string; data: TData };
        } catch {
            return null;
        }
    }

    return {
        save,
        load,
    };
}
