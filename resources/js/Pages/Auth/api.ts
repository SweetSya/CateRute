import { store as loginStore } from '@/actions/App/Http/Controllers/Web/Auth/AuthenticatedSessionController';

export function getLoginPostUrl(): string {
    return loginStore.url();
}
