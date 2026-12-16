<script setup lang="ts">
import { Head, useForm } from '@inertiajs/vue3';
import { UtensilsCrossed } from 'lucide-vue-next';
import AppInput from '@/components/ui/AppInput.vue';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import { Checkbox } from '@/components/ui/checkbox';
import AuthLayout from '@/layouts/AuthLayout.vue';
import { getLoginPostUrl } from './api';

const form = useForm({
    email: '',
    password: '',
    remember: false,
});

function submit(): void {
    form.post(getLoginPostUrl(), {
        onFinish: () => {
            form.reset('password');
        },
    });
}
</script>

<template>
    <AuthLayout>
        <Head title="Masuk" />

        <div class="mb-6 flex flex-col items-center text-center">
            <div
                class="mb-3 flex size-14 items-center justify-center rounded-2xl bg-gradient-to-br from-primary to-primary-dark text-white shadow-md"
            >
                <UtensilsCrossed class="size-7" />
            </div>
            <h1 class="text-2xl font-bold tracking-tight text-foreground">
                KaterRute
            </h1>
            <p class="mt-1 text-sm text-muted-foreground">
                Masuk dengan akun dapur Anda untuk mulai operasional
            </p>
        </div>

        <Card>
            <CardHeader class="pb-4">
                <CardTitle>Masuk ke Dapur</CardTitle>
                <CardDescription>
                    Akses otomatis disesuaikan dengan dapur & peran akun Anda.
                </CardDescription>
            </CardHeader>

            <CardContent>
                <form class="flex flex-col gap-4" @submit.prevent="submit">
                    <AppInput
                        v-model="form.email"
                        type="email"
                        label="Email"
                        placeholder="owner@dapursari.test"
                        autocomplete="email"
                        required
                        :error="form.errors.email"
                    />

                    <AppInput
                        v-model="form.password"
                        type="password"
                        label="Password"
                        placeholder="Masukkan password"
                        autocomplete="current-password"
                        required
                        :error="form.errors.password"
                    />

                    <label
                        class="flex cursor-pointer items-center gap-2.5 text-sm text-muted-foreground"
                    >
                        <Checkbox
                            :model-value="form.remember"
                            @update:model-value="(val) => (form.remember = val)"
                        />
                        <span>Ingat saya di perangkat ini</span>
                    </label>

                    <Button
                        type="submit"
                        class="mt-1 w-full"
                        :disabled="form.processing"
                    >
                        {{ form.processing ? 'Memproses...' : 'Masuk' }}
                    </Button>
                </form>
            </CardContent>
        </Card>
    </AuthLayout>
</template>
