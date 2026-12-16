export type ParsedCoordinate = {
    latitude: number;
    longitude: number;
};

export function useCoordinateParser() {
    function parseLocally(input: string): ParsedCoordinate | null {
        const trimmed = input.trim();

        if (trimmed === '') {
            return null;
        }

        const patterns = [
            /^\s*(-?\d{1,2}\.\d+)\s*,\s*(-?\d{1,3}\.\d+)\s*$/,
            /!3d(-?\d{1,2}\.\d+)!4d(-?\d{1,3}\.\d+)/,
            /@(-?\d{1,2}\.\d+),(-?\d{1,3}\.\d+)/,
            /[?&](?:q|ll|query|destination)=(-?\d{1,2}\.\d+)(?:%2C|,)\s*(-?\d{1,3}\.\d+)/i,
            /\/(?:search|place|dir)\/(-?\d{1,2}\.\d+),(-?\d{1,3}\.\d+)/i,
        ];

        for (const pattern of patterns) {
            const match = trimmed.match(pattern);

            if (match?.[1] && match[2]) {
                const latitude = Number.parseFloat(match[1]);
                const longitude = Number.parseFloat(match[2]);

                if (
                    latitude >= -90 &&
                    latitude <= 90 &&
                    longitude >= -180 &&
                    longitude <= 180
                ) {
                    return {
                        latitude: Number(latitude.toFixed(7)),
                        longitude: Number(longitude.toFixed(7)),
                    };
                }
            }
        }

        return null;
    }

    return {
        parseLocally,
    };
}
