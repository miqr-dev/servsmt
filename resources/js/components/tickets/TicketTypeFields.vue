<script setup lang="ts">
import { computed } from 'vue';
import { isChecked } from '@/lib/checkbox';
import { TICKET_VIEW_GROUPS, type AdContext, type TicketDetail, type TicketViewContext } from '@/lib/ticketViewFields';

/**
 * The type-specific fields of an IT ticket (33 of 35 types, see
 * lib/ticketViewFields.ts): heading, label/value fields, the warning line and
 * the flag badges. Moved out of Tickets/Show.vue (2026-11-26) so the ticket
 * page and the cards of "IT-Tickets je Standort" (Controlling/ItTickets.vue)
 * show exactly the same. Read only. Neuer Mitarbeiter / Neuer Teilnehmer
 * have their own layouts on those pages.
 */
const props = withDefaults(
    defineProps<{
        ticket: TicketDetail;
        viewKey: string;
        ad?: AdContext | null;
        telNewRoom?: { rname: string | null; altrname: string | null } | null;
        telNewAddress?: { address: string | null } | null;
        /** smaller heading for cards */
        compact?: boolean;
    }>(),
    { ad: null, telNewRoom: null, telNewAddress: null, compact: false },
);

const viewContext = computed<TicketViewContext>(() => ({
    ticket: props.ticket,
    telNewRoom: props.telNewRoom,
    telNewAddress: props.telNewAddress,
    ad: props.ad,
}));
const viewGroup = computed(() => TICKET_VIEW_GROUPS[props.viewKey] ?? null);
const groupHeading = computed(() => viewGroup.value?.heading?.(viewContext.value) ?? props.ticket.problem_type);
const visibleFlags = computed(() => (viewGroup.value?.flags ?? []).filter((f) => isChecked(props.ticket[f.key])));
/** stacked groups: one line per field, fields with the same `row` key side by side */
const stackedRows = computed(() => {
    const rows: { key: string; fields: NonNullable<typeof viewGroup.value>['fields'] }[] = [];
    (viewGroup.value?.fields ?? []).forEach((field, i) => {
        const last = rows[rows.length - 1];
        if (field.row && last?.key === field.row) last.fields.push(field);
        else rows.push({ key: field.row ?? `f${i}`, fields: [field] });
    });

    return rows;
});
</script>

<template>
    <div class="flex flex-col gap-3">
        <h4 v-if="!compact" class="ticket_header text-center font-semibold">{{ groupHeading }}</h4>
        <h4 v-else-if="groupHeading !== ticket.problem_type" class="text-sm font-semibold">{{ groupHeading }}</h4>
        <!-- stacked (e.g. E-Mail-Weiterleitung): one below the other -->
        <div v-if="viewGroup?.stacked" class="flex flex-col gap-3">
            <div v-for="row in stackedRows" :key="row.key" class="flex flex-wrap gap-x-12 gap-y-3">
                <div v-for="field in row.fields" :key="field.label">
                    <span class="text-muted-foreground text-xs">{{ field.label }}</span>
                    <p class="font-medium" :class="field.valueClass">{{ field.value(viewContext) }}</p>
                </div>
            </div>
        </div>
        <div v-else-if="viewGroup" class="grid grid-cols-1 gap-3" :class="compact ? 'sm:grid-cols-2' : 'sm:grid-cols-3'">
            <div v-for="field in viewGroup.fields" :key="field.label">
                <span class="text-muted-foreground text-xs">{{ field.label }}</span>
                <p class="font-medium" :class="field.valueClass">{{ field.value(viewContext) }}</p>
            </div>
        </div>
        <template v-if="viewGroup?.warning && ticket[viewGroup.warning.key]">
            <p class="text-destructive font-bold" :class="compact ? 'text-sm' : 'text-lg'">{{ viewGroup.warning.label }}</p>
        </template>
        <template v-if="visibleFlags.length">
            <strong v-if="viewGroup?.flagsHeading" style="color: #661421">{{ viewGroup.flagsHeading }}</strong>
            <div class="flex flex-wrap gap-3">
                <span v-for="flag in visibleFlags" :key="flag.label" class="inline-flex items-center gap-1 text-sm font-medium">
                    {{ flag.label }}
                </span>
            </div>
        </template>
    </div>
</template>
