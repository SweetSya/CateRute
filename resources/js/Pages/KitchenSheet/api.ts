import { index as kitchenSheetIndex } from '@/routes/kitchen-sheet';

export function getKitchenSheetUrl(): string {
    return kitchenSheetIndex.url();
}
