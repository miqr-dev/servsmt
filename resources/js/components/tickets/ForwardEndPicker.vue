<script setup lang="ts">
import { router } from '@inertiajs/vue3';
import { CalendarPlus } from '@lucide/vue';
import { computed, ref } from 'vue';
import { toast } from 'vue-sonner';
import { isoDate } from '@/lib/ticketDates';

/**
 * "Bis eintragen" for an E-Mail-Weiterleitung saved with "Bis: unbekannt"
 * (2026-11-27, ForwardingEndController, App\Support\ForwardingEnd).
 * Shown only where the server says the user may (creator, Sekretariat of the
 * Standort, Super_Admin): ticket page, Dashboard lists, E-Mail-Weiterleitungen.
 * After saving, Inertia reloads the page props, so the row shows the date.
 */
const props = withDefaults(
    defineProps<{
        ticketId: number;
        /** start of the forwarding (Benötigt ab): earliest allowed Bis */
        start?: string | null;
    }>(),
    { start: null },
);

const open = ref(false);
const value = ref('');
const saving = ref(false);

function pad(n: number): string {
    return String(n).padStart(2, '0');
}
/** "2026-12-01" stays; an ISO timestamp becomes the local date */
function localIso(v: string | null | undefined): string {
    if (!v) return '';
    if (/^\d{4}-\d{2}-\d{2}$/.test(v)) return v;
    const d = new Date(v);
    return Number.isNaN(d.getTime()) ? '' : `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())}`;
}

const min = computed(() => localIso(props.start));

function openPicker() {
    const today = isoDate();
    value.value = min.value && min.value > today ? min.value : today;
    open.value = true;
}

function save() {
    if (!value.value || saving.value) return;
    saving.value = true;
    router.post(
        `/ticket/${props.ticketId}/forward-end`,
        { forward_to_at: value.value },
        {
            preserveScroll: true,
            onSuccess: () => {
                open.value = false;
            },
            onError: (errors) => {
                toast.error(errors.forward_to_at ?? Object.values(errors)[0] ?? 'Das Bis-Datum konnte nicht gespeichert werden.');
            },
            onFinish: () => {
                saving.value = false;
            },
        },
    );
}
</script>

<template>
    <button
        v-if="!open"
        type="button"
        class="inline-flex items-center gap-1 rounded-md border border-sky-300 bg-sky-50 px-2 py-0.5 text-xs font-medium whitespace-nowrap text-sky-800 hover:bg-sky-100 dark:border-sky-800 dark:bg-sky-950 dark:text-sky-200"
        @click="openPicker"
    >
        <CalendarPlus class="size-3.5" />
        Bis eintragen
    </button>
    <form v-else class="inline-flex flex-wrap items-center gap-1.5" @submit.prevent="save">
        <input
            v-model="value"
            type="date"
            :min="min || undefined"
            required
            aria-label="Bis-Datum"
            class="border-input bg-background h-8 rounded-md border px-2 text-sm"
        />
        <button
            type="submit"
            :disabled="saving || !value"
            class="bg-primary text-primary-foreground hover:bg-primary/90 inline-flex h-8 items-center rounded-md px-3 text-xs disabled:opacity-60"
        >
            Speichern
        </button>
        <button type="button" class="text-muted-foreground h-8 px-1.5 text-xs hover:underline" @click="open = false">Abbrechen</button>
    </form>
</template>
