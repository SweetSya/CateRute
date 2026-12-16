<script setup lang="ts">
import { Link, router, usePage } from '@inertiajs/vue3';
import { Bike, CheckCircle2, LogOut, Navigation } from 'lucide-vue-next';
import { Badge } from '@/components/ui/badge';
import { Toaster } from '@/components/ui/sonner';
import { useKitchen } from '@/composables/useKitchen';
import { logout } from '@/routes';
import { index as courierIndex } from '@/routes/courier';

const page = usePage();
const { user, kitchen } = useKitchen();

function handleLogout(): void {
    router.post(logout.url());
}
</script>

<template>
    <div class="flex min-h-screen flex-col bg-secondary text-foreground">
        <header
            class="sticky top-0 z-30 bg-gradient-to-r from-primary to-primary-dark px-4 py-3.5 text-white shadow-sm"
        >
            <div
                class="mx-auto flex max-w-md items-center justify-between gap-3"
            >
                <div class="flex min-w-0 items-center gap-2.5">
                    <div
                        class="flex size-9 shrink-0 items-center justify-center rounded-xl bg-white/15"
                    >
                        <Bike class="size-5 text-white" />
                    </div>
                    <div class="flex min-w-0 flex-col">
                        <span class="truncate text-sm font-bold">
                            {{ kitchen?.name ?? 'Mode Kurir' }}
                        </span>
                        <span class="truncate text-xs text-white/80">
                            {{ user?.name }}
                        </span>
                    </div>
                </div>

                <Badge
                    v-if="user?.courier_code"
                    class="border-white/25 bg-white/15 text-white"
                >
                    {{ user.courier_code }}
                </Badge>
            </div>
        </header>

        <main class="mx-auto w-full max-w-md flex-1 px-4 py-4 pb-24">
            <slot />
        </main>

        <nav
            aria-label="Navigasi Kurir"
            class="safe-area-bottom fixed inset-x-0 bottom-0 z-40 border-t border-border bg-white/95 backdrop-blur-md"
        >
            <div
                class="mx-auto flex h-16 max-w-md items-stretch justify-around px-2"
            >
                <Link
                    :href="courierIndex.url()"
                    class="relative flex flex-1 flex-col items-center justify-center gap-1 text-[11px] font-medium"
                    :class="
                        page.url.startsWith(courierIndex.url())
                            ? 'text-primary'
                            : 'text-muted-foreground'
                    "
                >
                    <span
                        v-if="page.url.startsWith(courierIndex.url())"
                        class="absolute top-0 h-0.5 w-8 rounded-full bg-primary"
                    />
                    <Navigation class="size-5" />
                    <span>Tugas Hari Ini</span>
                </Link>

                <button
                    type="button"
                    disabled
                    class="flex flex-1 flex-col items-center justify-center gap-1 text-[11px] font-medium text-muted-foreground/45"
                >
                    <CheckCircle2 class="size-5" />
                    <span>Selesai</span>
                </button>

                <button
                    type="button"
                    class="flex flex-1 cursor-pointer flex-col items-center justify-center gap-1 text-[11px] font-medium text-muted-foreground hover:text-primary"
                    @click="handleLogout"
                >
                    <LogOut class="size-5" />
                    <span>Keluar</span>
                </button>
            </div>
        </nav>

        <Toaster />
    </div>
</template>
