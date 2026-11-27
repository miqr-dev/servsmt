<script setup lang="ts">
import { usePage } from '@inertiajs/vue3';
import { Lock, Send, Trash2 } from '@lucide/vue';
import axios from 'axios';
import { computed, ref } from 'vue';
import { toast } from 'vue-sonner';
import type { Auth } from '@/types';

/**
 * Internal comments between Controlling and IT on one IT ticket (2026-11-26,
 * App\Support\ControllingComments, ControllingCommentController).
 * Used under each card of Controlling/ItTickets.vue and on Tickets/Show.vue
 * (only rendered there for IT staff / Controlling - the server sends no data
 * to anyone else). The creator never sees these comments and gets no mail.
 * Plain text; own comments can be deleted.
 */

export type ControllingComment = {
    id: number;
    user_id: number | null;
    name: string;
    side: 'it' | 'controlling';
    comment: string;
    created_at: string | null;
    mine: boolean;
};

const props = withDefaults(
    defineProps<{
        ticketId: number;
        comments: ControllingComment[];
        /** "Neu" badge: unread comments when the page was opened */
        isNew?: boolean;
    }>(),
    { isNew: false },
);

const page = usePage<{ auth: Auth }>();
const isIt = computed(() => {
    const roles = page.props.auth.user?.roles ?? [];
    return roles.includes('Super_Admin') || roles.includes('admin');
});

const list = ref<ControllingComment[]>([...props.comments]);
const text = ref('');
const sending = ref(false);

function formatDateTime(value: string | null): string {
    if (!value) return '';
    return new Date(value).toLocaleString('de-DE', { day: '2-digit', month: '2-digit', year: 'numeric', hour: '2-digit', minute: '2-digit' });
}

function errorMessage(e: unknown, fallback: string): string {
    if (axios.isAxiosError(e)) {
        const data = e.response?.data as { message?: string; errors?: Record<string, string[]> } | undefined;
        return data?.errors?.comment?.[0] ?? data?.message ?? fallback;
    }
    return fallback;
}

async function send() {
    const value = text.value.trim();
    if (!value || sending.value) return;
    sending.value = true;
    try {
        const { data } = await axios.post<ControllingComment>(`/controlling/tickets/${props.ticketId}/comments`, { comment: value });
        list.value.push(data);
        text.value = '';
        toast.success(isIt.value ? 'Antwort gespeichert, Controlling wurde benachrichtigt.' : 'Kommentar gespeichert, die IT wurde benachrichtigt.');
    } catch (e) {
        toast.error(errorMessage(e, 'Kommentar konnte nicht gespeichert werden.'));
    } finally {
        sending.value = false;
    }
}

async function remove(c: ControllingComment) {
    if (!confirm('Diesen Kommentar löschen?')) return;
    try {
        await axios.post(`/controlling/comments/${c.id}/delete`);
        list.value = list.value.filter((x) => x.id !== c.id);
    } catch (e) {
        toast.error(errorMessage(e, 'Kommentar konnte nicht gelöscht werden.'));
    }
}
</script>

<template>
    <section class="rounded-lg border border-violet-200 bg-violet-50/60 p-3 dark:border-violet-900 dark:bg-violet-950/30">
        <header class="flex flex-wrap items-center gap-2">
            <Lock class="h-4 w-4 text-violet-700 dark:text-violet-300" />
            <h4 class="text-sm font-semibold text-violet-900 dark:text-violet-100">Interne Kommentare: Controlling ↔ IT</h4>
            <span v-if="isNew" class="rounded-full bg-violet-600 px-2 py-0.5 text-xs font-semibold text-white">Neu</span>
        </header>
        <p class="text-muted-foreground mt-1 text-xs">
            Nur IT und Controlling sehen diese Kommentare. Der Ersteller des Tickets (und die Beteiligten) sehen sie nicht und werden nicht benachrichtigt.
        </p>

        <ul v-if="list.length" class="mt-3 flex flex-col gap-2">
            <li v-for="c in list" :key="c.id" class="bg-background rounded-md border p-2 text-sm">
                <div class="flex flex-wrap items-center gap-2 text-xs">
                    <span class="font-semibold">{{ c.name }}</span>
                    <span
                        class="rounded px-1.5 py-0.5 font-medium"
                        :class="c.side === 'it' ? 'bg-sky-100 text-sky-800 dark:bg-sky-950 dark:text-sky-200' : 'bg-violet-100 text-violet-800 dark:bg-violet-950 dark:text-violet-200'"
                    >
                        {{ c.side === 'it' ? 'IT' : 'Controlling' }}
                    </span>
                    <span class="text-muted-foreground">{{ formatDateTime(c.created_at) }}</span>
                    <button
                        v-if="c.mine"
                        type="button"
                        class="text-muted-foreground hover:text-destructive ml-auto rounded p-0.5"
                        title="Eigenen Kommentar löschen"
                        @click="remove(c)"
                    >
                        <Trash2 class="h-3.5 w-3.5" />
                    </button>
                </div>
                <p class="mt-1 break-words whitespace-pre-line">{{ c.comment }}</p>
            </li>
        </ul>

        <form class="mt-3 flex flex-col gap-2" @submit.prevent="send">
            <textarea
                v-model="text"
                rows="2"
                maxlength="5000"
                class="border-input bg-background rounded-md border px-3 py-2 text-sm"
                :placeholder="isIt ? 'Antwort an Controlling…' : 'Kommentar an die IT…'"
                @keydown.ctrl.enter.prevent="send"
            ></textarea>
            <button
                type="submit"
                :disabled="sending || !text.trim()"
                class="inline-flex h-8 items-center gap-1.5 self-end rounded-md bg-violet-700 px-3 text-xs font-medium text-white hover:bg-violet-800 disabled:opacity-50"
            >
                <Send class="h-3.5 w-3.5" />
                {{ isIt ? 'An Controlling senden' : 'An die IT senden' }}
            </button>
        </form>
    </section>
</template>
