import { dashboard } from '@/routes';

export function getDashboardUrl(): string {
    return dashboard.url();
}
