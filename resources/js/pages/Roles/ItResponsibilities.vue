<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import { MapPin } from '@lucide/vue';
import { h } from 'vue';
import RoleMembersCard, { type MemberOption } from '@/components/RoleMembersCard.vue';
import AppLayout from '@/layouts/AppLayout.vue';
import type { BreadcrumbItem } from '@/types';

/**
 * Rollen & Berechtigungen > IT (ItResponsibilityController, 2026-11-26).
 * - Controlling: "IT-Tickets je Standort" (/controlling/it-tickets), read only.
 * Only Super_Admin reaches this page and adds / removes members.
 */
defineProps<{
    controlling: MemberOption[];
    users: MemberOption[];
}>();

defineOptions({
    layout: (h_: typeof h, page: unknown) => {
        const breadcrumbs: BreadcrumbItem[] = [
            { title: 'Rollen & Berechtigungen', href: '/roles' },
            { title: 'IT', href: '/it-zustaendigkeiten' },
        ];

        return h_(AppLayout, { breadcrumbs }, () => page);
    },
});
</script>

<template>
    <Head title="IT-Zuständigkeiten" />

    <div class="mx-auto flex w-full max-w-6xl flex-1 flex-col gap-6 p-4 md:p-6">
        <div>
            <h1 class="text-xl font-semibold">IT-Zuständigkeiten</h1>
            <p class="text-muted-foreground text-sm">Wer die offenen IT-Tickets je Standort ansehen darf.</p>
        </div>

        <RoleMembersCard
            role="Controlling"
            title="Controlling"
            description="darf die Seite „IT-Tickets je Standort“ öffnen: alle offenen IT-Tickets nach Stadt, mit Anzahl (inkl. Vor Ort). Nur ansehen, keine Aktionen. Super_Admin sieht die Seite immer."
            :icon="MapPin"
            :members="controlling"
            :users="users"
            empty-warning="Niemand hat diese Rolle - nur Super_Admin kann die Seite öffnen."
        />
    </div>
</template>
