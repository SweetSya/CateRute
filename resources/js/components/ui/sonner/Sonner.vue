<script setup lang="ts">
import { Toaster as Sonner } from 'vue-sonner';
</script>

<template>
    <Sonner
        position="top-center"
        rich-colors
        close-button
        :toast-options="{
            class: 'rounded-xl border border-border shadow-md font-sans',
        }"
    />
</template>
