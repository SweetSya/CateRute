<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import { ref } from 'vue';
import AppPageHeader from '@/components/ui/AppPageHeader.vue';
import { Tabs, TabsContent, TabsList, TabsTrigger } from '@/components/ui/tabs';
import { useKitchen } from '@/composables/useKitchen';
import AppLayout from '@/layouts/AppLayout.vue';
import DietaryTagsTab from '@/Pages/Settings/components/DietaryTagsTab.vue';
import KitchenProfileTab from '@/Pages/Settings/components/KitchenProfileTab.vue';
import SubscriptionPlansTab from '@/Pages/Settings/components/SubscriptionPlansTab.vue';
import TeamMembersTab from '@/Pages/Settings/components/TeamMembersTab.vue';
import TimeSlotsTab from '@/Pages/Settings/components/TimeSlotsTab.vue';

const activeTab = ref('profile');
const { supportsSubscriptions } = useKitchen();
</script>

<template>
    <AppLayout>
        <Head title="Pengaturan Dapur" />

        <div class="flex flex-col gap-5">
            <AppPageHeader
                title="Pengaturan Dapur"
                subtitle="Kelola profil dapur, model operasional, kloter antar, pantangan, dan tim kurir."
            />

            <Tabs v-model="activeTab" default-value="profile">
                <TabsList>
                    <TabsTrigger value="profile">Profil & Hub</TabsTrigger>
                    <TabsTrigger value="time-slots">Time Slot</TabsTrigger>
                    <TabsTrigger value="dietary-tags">Pantangan</TabsTrigger>
                    <TabsTrigger v-if="supportsSubscriptions" value="plans"
                        >Paket</TabsTrigger
                    >
                    <TabsTrigger value="team">Tim & Kurir</TabsTrigger>
                </TabsList>

                <TabsContent value="profile">
                    <KitchenProfileTab />
                </TabsContent>

                <TabsContent value="time-slots">
                    <TimeSlotsTab />
                </TabsContent>

                <TabsContent value="dietary-tags">
                    <DietaryTagsTab />
                </TabsContent>

                <TabsContent v-if="supportsSubscriptions" value="plans">
                    <SubscriptionPlansTab />
                </TabsContent>

                <TabsContent value="team">
                    <TeamMembersTab />
                </TabsContent>
            </Tabs>
        </div>
    </AppLayout>
</template>
