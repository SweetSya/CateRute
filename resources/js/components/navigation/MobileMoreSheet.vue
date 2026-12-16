<script setup lang="ts">
import { router } from '@inertiajs/vue3';
import { LogOut, Printer, Settings, Store, Users } from 'lucide-vue-next';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Separator } from '@/components/ui/separator';
import {
    Sheet,
    SheetContent,
    SheetDescription,
    SheetHeader,
    SheetTitle,
} from '@/components/ui/sheet';
import { useKitchen } from '@/composables/useKitchen';
import { logout } from '@/routes';

const props = defineProps<{
    open: boolean;
}>();

const emit = defineEmits<{
    'update:open': [value: boolean];
}>();

const { user, kitchen, isManager } = useKitchen();

function handleLogout(): void {
    emit('update:open', false);
    router.post(logout.url());
}
</script>

<template>
    <Sheet :open="props.open" @update:open="(val) => emit('update:open', val)">
        <SheetContent side="bottom">
            <SheetHeader>
                <div class="flex items-center gap-3">
                    <div
                        class="flex size-10 items-center justify-center rounded-xl bg-primary text-white"
                    >
                        <Store class="size-5" />
                    </div>
                    <div class="flex flex-col">
                        <SheetTitle>{{
                            kitchen?.name ?? 'Dapur Aktif'
                        }}</SheetTitle>
                        <SheetDescription>
                            {{ user?.name }} · {{ user?.role_label }}
                        </SheetDescription>
                    </div>
                </div>
            </SheetHeader>

            <div class="flex flex-wrap items-center gap-2">
                <Badge v-if="kitchen" variant="brandSoft">
                    Mode: {{ kitchen.order_mode_label }}
                </Badge>
                <Badge v-if="user" variant="secondary">
                    {{ user.email }}
                </Badge>
            </div>

            <Separator />

            <div class="flex flex-col gap-1.5">
                <div
                    v-if="isManager"
                    class="flex items-center justify-between rounded-xl border border-border/70 bg-secondary/50 px-3.5 py-3 text-sm text-muted-foreground"
                >
                    <span class="flex items-center gap-2.5">
                        <Users class="size-4" />
                        <span>Pelanggan</span>
                    </span>
                    <Badge variant="outline">Fase 3</Badge>
                </div>

                <div
                    class="flex items-center justify-between rounded-xl border border-border/70 bg-secondary/50 px-3.5 py-3 text-sm text-muted-foreground"
                >
                    <span class="flex items-center gap-2.5">
                        <Printer class="size-4" />
                        <span>Cetak Label</span>
                    </span>
                    <Badge variant="outline">Fase 7</Badge>
                </div>

                <div
                    v-if="isManager"
                    class="flex items-center justify-between rounded-xl border border-border/70 bg-secondary/50 px-3.5 py-3 text-sm text-muted-foreground"
                >
                    <span class="flex items-center gap-2.5">
                        <Settings class="size-4" />
                        <span>Pengaturan Dapur</span>
                    </span>
                    <Badge variant="outline">Fase 2</Badge>
                </div>
            </div>

            <Button
                type="button"
                variant="outline"
                class="mt-1 w-full border-primary/25 text-primary hover:bg-primary-soft hover:text-primary-dark"
                @click="handleLogout"
            >
                <LogOut class="size-4" />
                <span>Keluar Akun</span>
            </Button>
        </SheetContent>
    </Sheet>
</template>
