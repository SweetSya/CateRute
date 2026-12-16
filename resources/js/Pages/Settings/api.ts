import { useApi } from '@/composables/useApi';
import {
    destroy as destroyDietaryTag,
    index as listDietaryTags,
    store as storeDietaryTag,
    update as updateDietaryTag,
} from '@/routes/api/settings/dietary-tags';
import {
    show as showKitchenSettings,
    update as updateKitchenSettings,
} from '@/routes/api/settings/kitchen';
import {
    destroy as destroySubscriptionPlan,
    index as listSubscriptionPlans,
    store as storeSubscriptionPlan,
    update as updateSubscriptionPlan,
} from '@/routes/api/settings/subscription-plans';
import {
    destroy as destroyTeamMember,
    index as listTeamMembers,
    store as storeTeamMember,
    update as updateTeamMember,
} from '@/routes/api/settings/team-members';
import {
    destroy as destroyTimeSlot,
    index as listTimeSlots,
    store as storeTimeSlot,
    update as updateTimeSlot,
} from '@/routes/api/settings/time-slots';
import type {
    DietaryTag,
    KitchenSettings,
    SubscriptionPlan,
    TeamMember,
    TimeSlot,
} from '@/types';

export function useSettingsApi() {
    const api = useApi();

    return {
        ...api,

        fetchKitchen: () =>
            api.request<KitchenSettings>(showKitchenSettings.url()),
        saveKitchen: (payload: FormData) =>
            api.request<KitchenSettings>(updateKitchenSettings.url(), {
                method: 'POST',
                body: payload,
                successToast: 'Pengaturan dapur berhasil disimpan.',
            }),

        fetchTimeSlots: () => api.request<TimeSlot[]>(listTimeSlots.url()),
        createTimeSlot: (payload: Record<string, unknown>) =>
            api.request<TimeSlot>(storeTimeSlot.url(), {
                method: 'POST',
                body: payload,
                successToast: 'Time slot berhasil ditambahkan.',
            }),
        editTimeSlot: (id: number, payload: Record<string, unknown>) =>
            api.request<TimeSlot>(updateTimeSlot.url(id), {
                method: 'PUT',
                body: payload,
                successToast: 'Time slot berhasil diperbarui.',
            }),
        removeTimeSlot: (id: number) =>
            api.request<null>(destroyTimeSlot.url(id), {
                method: 'DELETE',
                successToast: 'Time slot berhasil dihapus.',
            }),

        fetchDietaryTags: () =>
            api.request<DietaryTag[]>(listDietaryTags.url()),
        createDietaryTag: (payload: Record<string, unknown>) =>
            api.request<DietaryTag>(storeDietaryTag.url(), {
                method: 'POST',
                body: payload,
                successToast: 'Tag pantangan berhasil ditambahkan.',
            }),
        editDietaryTag: (id: number, payload: Record<string, unknown>) =>
            api.request<DietaryTag>(updateDietaryTag.url(id), {
                method: 'PUT',
                body: payload,
                successToast: 'Tag pantangan berhasil diperbarui.',
            }),
        removeDietaryTag: (id: number) =>
            api.request<null>(destroyDietaryTag.url(id), {
                method: 'DELETE',
                successToast: 'Tag pantangan berhasil dihapus.',
            }),

        fetchPlans: () =>
            api.request<SubscriptionPlan[]>(listSubscriptionPlans.url()),
        createPlan: (payload: Record<string, unknown>) =>
            api.request<SubscriptionPlan>(storeSubscriptionPlan.url(), {
                method: 'POST',
                body: payload,
                successToast: 'Paket langganan berhasil ditambahkan.',
            }),
        editPlan: (id: number, payload: Record<string, unknown>) =>
            api.request<SubscriptionPlan>(updateSubscriptionPlan.url(id), {
                method: 'PUT',
                body: payload,
                successToast: 'Paket langganan berhasil diperbarui.',
            }),
        removePlan: (id: number) =>
            api.request<null>(destroySubscriptionPlan.url(id), {
                method: 'DELETE',
                successToast: 'Paket langganan berhasil dihapus.',
            }),

        fetchTeamMembers: () =>
            api.request<TeamMember[]>(listTeamMembers.url()),
        createTeamMember: (payload: Record<string, unknown>) =>
            api.request<TeamMember>(storeTeamMember.url(), {
                method: 'POST',
                body: payload,
                successToast: 'Anggota tim berhasil ditambahkan.',
            }),
        editTeamMember: (id: number, payload: Record<string, unknown>) =>
            api.request<TeamMember>(updateTeamMember.url(id), {
                method: 'PUT',
                body: payload,
                successToast: 'Anggota tim berhasil diperbarui.',
            }),
        removeTeamMember: (id: number) =>
            api.request<null>(destroyTeamMember.url(id), {
                method: 'DELETE',
                successToast: 'Anggota tim berhasil dihapus.',
            }),
    };
}
