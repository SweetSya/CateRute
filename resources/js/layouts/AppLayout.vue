<script setup lang="ts">
import { ref } from 'vue';
import BottomNavBar from '@/components/navigation/BottomNavBar.vue';
import MobileMoreSheet from '@/components/navigation/MobileMoreSheet.vue';
import SidebarNav from '@/components/navigation/SidebarNav.vue';
import TopBar from '@/components/navigation/TopBar.vue';
import { Toaster } from '@/components/ui/sonner';

const moreOpen = ref(false);
</script>

<template>
    <div class="flex min-h-screen bg-secondary text-foreground">
        <SidebarNav />

        <div class="flex min-w-0 flex-1 flex-col">
            <TopBar />

            <main
                class="mx-auto w-full max-w-6xl flex-1 px-4 py-5 pb-24 md:px-6 md:py-6 md:pb-8"
            >
                <slot />
            </main>
        </div>

        <BottomNavBar @open-more="moreOpen = true" />
        <MobileMoreSheet v-model:open="moreOpen" />
        <Toaster />
    </div>
</template>
