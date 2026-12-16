import { index as courierIndex } from '@/routes/courier';

export function getCourierTasksUrl(): string {
    return courierIndex.url();
}
