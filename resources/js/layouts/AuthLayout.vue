<script setup lang="ts">
import { Toaster } from '@/components/ui/sonner';
</script>

<template>
    <div class="flex min-h-screen flex-col bg-secondary text-foreground">
        <div
            class="h-1.5 w-full bg-gradient-to-r from-primary via-primary-dark to-primary"
        />

        <main
            class="flex flex-1 flex-col items-center justify-center px-4 py-8"
        >
            <div class="w-full max-w-sm">
                <slot />
            </div>
        </main>

        <footer class="py-4 text-center text-xs text-muted-foreground">
            KaterRute · Manajemen Katering & Optimasi Rute Harian
        </footer>

        <Toaster />
    </div>
</template>
