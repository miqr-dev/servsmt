<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { Check, ExternalLink, MapPin, MessageSquare } from '@lucide/vue';
import { computed, h, nextTick, onMounted, ref } from 'vue';
import ControllingComments, { type ControllingComment } from '@/components/tickets/ControllingComments.vue';
import TicketTypeFields from '@/components/tickets/TicketTypeFields.vue';
import AppLayout from '@/layouts/AppLayout.vue';
import { isChecked } from '@/lib/checkbox';
import { safeHtml } from '@/lib/safeHtml';
import { ticketPriorityBadgeClass, ticketPriorityLabel, ticketStatusMeta } from '@/lib/ticketStatus';
import type { AdContext, TicketDetail } from '@/lib/ticketViewFields';
import type { BreadcrumbItem } from '@/types';

/**
 * "IT-Tickets je Standort" (ControllingController@itTickets, 2026-11-26).
 * Role Controlling + Super_Admin. Read only.
 *
 * On top: every city with its number of open IT tickets (incl. "Vor Ort").
 * Below: the open tickets of the selected city as cards, oldest first, with
 * the same type fields as the ticket page (components/tickets/TicketTypeFields.vue).
 * City = Ort of the ticket's creator. The selected city is in the URL (?city=).
 * Only IT staff get the "Ticket öffnen" link (the ticket page is IT / creator only).
 * Under each card: internal comments Controlling <-> IT (components/tickets/
 * ControllingComments.vue) - never shown to the creator. ?ticket=123 scrolls
 * to that card (links in the comment mails).
 */

type CityCount = { name: string; count: number; vorOrt: number };
type CardTicket = TicketDetail & {
    comments_count?: number;
    participant_required_at?: string | null;
};
type Card = {
    ticket: CardTicket;
    viewKey: string;
    ad: AdContext | null;
    telNewRoom: { rname: string | null; altrname: string | null } | null;
    telNewAddress: { address: string | null } | null;
    participants: { id: number; vorname: string | null; nachname: string | null; course: string | null; location: string | null }[];
    /** Beteiligte, full names */
    watchers: string[];
    /** internal comments Controlling <-> IT */
    controllingComments: ControllingComment[];
};

const props = defineProps<{
    cities: CityCount[];
    city: string;
    total: number;
    tickets: Card[];
    canOpen: boolean;
    /** cards with Controlling comments that were unread when the page opened */
    newCommentTicketIds: number[];
    /** ?ticket= : card to scroll to */
    focus: number | null;
}>();

const newComments = computed(() => new Set(props.newCommentTicketIds ?? []));
const highlighted = ref<number | null>(null);
onMounted(async () => {
    if (!props.focus) return;
    await nextTick();
    const el = document.getElementById(`ticket-${props.focus}`);
    if (!el) return;
    el.scrollIntoView({ behavior: 'smooth', block: 'start' });
    highlighted.value = props.focus;
    setTimeout(() => (highlighted.value = null), 2500);
});

defineOptions({
    layout: (h_: typeof h, page: unknown) => {
        const breadcrumbs: BreadcrumbItem[] = [{ title: 'IT-Tickets je Standort', href: '/controlling/it-tickets' }];

        return h_(AppLayout, { breadcrumbs }, () => page);
    },
});

const totalVorOrt = computed(() => props.cities.reduce((n, c) => n + c.vorOrt, 0));
const selected = computed(() => props.cities.find((c) => c.name === props.city) ?? null);

function cityHref(name: string): string {
    return `/controlling/it-tickets?city=${encodeURIComponent(name)}`;
}

function formatDate(value: string | null | undefined): string {
    if (!value) return '';
    return new Date(value).toLocaleDateString('de-DE', { day: '2-digit', month: '2-digit', year: 'numeric' });
}
function formatDateTime(value: string | null | undefined): string {
    if (!value) return '';
    return new Date(value).toLocaleString('de-DE', { day: '2-digit', month: '2-digit', year: 'numeric', hour: '2-digit', minute: '2-digit' });
}
/** "heute", "seit 1 Tag", "seit 12 Tagen" */
function age(value: string): string {
    const days = Math.floor((Date.now() - new Date(value).getTime()) / 86_400_000);
    if (days <= 0) return 'heute';

    return days === 1 ? 'seit 1 Tag' : `seit ${days} Tagen`;
}

function person(u: { vorname: string | null; name: string | null; username: string | null } | null | undefined): string {
    if (!u) return '';
    return `${u.vorname ?? ''} ${u.name ?? ''}`.trim() || (u.username ?? '');
}

/** Neuer Mitarbeiter: the mailboxes the "Erledigt 2" mail goes to (as on the ticket page) */
function employeeMailboxes(t: CardTicket): string[] {
    const list: string[] = [];
    if (t.email_berlin) list.push('Berlin');
    if (t.email_erfurt) list.push('Erfurt');
    if (t.email_suhl) list.push('Suhl');
    if (t.email_leipzig) list.push('Leipzig');
    if (t.email_dresden) list.push('Dresden');
    if (t.email_chemnitz) list.push('Chemnitz');
    if (t.email_lasch) list.push('Frau Lasch');
    if (t.email_lorenz) list.push('Herr Lorenz');
    if (t.email_custom) list.push(t.email_custom);
    return list;
}
</script>

<template>
    <Head title="IT-Tickets je Standort" />

    <div class="flex flex-1 flex-col gap-4 p-4">
        <div>
            <h1 class="text-xl font-semibold">IT-Tickets je Standort</h1>
            <p class="text-muted-foreground text-sm">
                Alle offenen IT-Tickets nach Stadt des Erstellers, älteste zuerst.
                Gesamt: <b>{{ total }}</b>, davon {{ totalVorOrt }} vor Ort.
            </p>
        </div>

        <!-- Cities with their number of open tickets (incl. Vor Ort) -->
        <nav class="flex flex-wrap gap-2" aria-label="Standorte">
            <Link
                v-for="c in cities"
                :key="c.name"
                :href="cityHref(c.name)"
                preserve-scroll
                class="inline-flex items-center gap-2 rounded-lg border px-3 py-2 text-sm shadow-sm transition-colors"
                :class="
                    c.name === city
                        ? 'bg-primary text-primary-foreground border-primary'
                        : c.count
                          ? 'bg-card hover:bg-accent'
                          : 'bg-card text-muted-foreground hover:bg-accent'
                "
                :aria-current="c.name === city ? 'page' : undefined"
            >
                <MapPin class="h-4 w-4 shrink-0" />
                <span class="font-medium">{{ c.name }}</span>
                <span
                    class="min-w-6 rounded-full px-1.5 text-center text-xs font-semibold"
                    :class="c.name === city ? 'bg-primary-foreground/20' : 'bg-muted'"
                >
                    {{ c.count }}
                </span>
                <span v-if="c.vorOrt" class="text-xs opacity-80">{{ c.vorOrt }} vor Ort</span>
            </Link>
        </nav>

        <div v-if="selected" class="flex flex-wrap items-baseline gap-x-3 border-b pb-2">
            <h2 class="text-lg font-semibold">{{ selected.name }}</h2>
            <span class="text-muted-foreground text-sm">
                {{ selected.count }} {{ selected.count === 1 ? 'offenes Ticket' : 'offene Tickets' }}<template v-if="selected.vorOrt">, davon {{ selected.vorOrt }} vor Ort</template>
            </span>
        </div>

        <p v-if="!tickets.length" class="text-muted-foreground rounded-xl border border-dashed p-8 text-center text-sm">
            Keine offenen IT-Tickets für diesen Standort.
        </p>

        <div v-else class="grid gap-4 xl:grid-cols-2">
            <article
                v-for="card in tickets"
                :id="`ticket-${card.ticket.id}`"
                :key="card.ticket.id"
                class="bg-card text-card-foreground flex scroll-mt-4 flex-col rounded-xl border shadow-sm transition-shadow"
                :class="highlighted === card.ticket.id ? 'ring-primary ring-2' : ''"
            >
                <!-- head: number, type, date, badges -->
                <header class="flex flex-wrap items-start justify-between gap-2 border-b p-4">
                    <div class="min-w-0">
                        <p class="text-muted-foreground text-xs">
                            #{{ card.ticket.id }} · erstellt {{ formatDateTime(card.ticket.created_at) }} · {{ age(card.ticket.created_at) }}
                        </p>
                        <h3 class="font-semibold" style="color: #661421">{{ card.ticket.problem_type }}</h3>
                    </div>
                    <div class="flex flex-wrap items-center gap-1.5">
                        <span class="rounded-full px-2 py-0.5 text-xs font-medium" :class="ticketPriorityBadgeClass(card.ticket.priority_id)">
                            {{ ticketPriorityLabel(card.ticket.priority_id) }}
                        </span>
                        <span class="bg-muted inline-flex items-center gap-1 rounded-full px-2 py-0.5 text-xs font-medium">
                            <component
                                :is="ticketStatusMeta(card.ticket.ticket_status_id).icon"
                                class="h-3.5 w-3.5"
                                :style="{ color: ticketStatusMeta(card.ticket.ticket_status_id).color }"
                            />
                            {{ ticketStatusMeta(card.ticket.ticket_status_id).label }}
                        </span>
                        <span
                            v-if="card.ticket.on_location"
                            class="rounded-full bg-amber-100 px-2 py-0.5 text-xs font-semibold text-amber-900 dark:bg-amber-950 dark:text-amber-200"
                        >
                            Vor Ort
                        </span>
                    </div>
                </header>

                <!-- who / where -->
                <dl class="grid grid-cols-2 gap-x-4 gap-y-2 p-4 text-sm sm:grid-cols-3">
                    <div>
                        <dt class="text-muted-foreground text-xs">Erstellt von</dt>
                        <dd class="font-medium">{{ person(card.ticket.subUser) || 'Unbekannt' }}</dd>
                    </div>
                    <div>
                        <dt class="text-muted-foreground text-xs">Standort</dt>
                        <dd class="font-medium">{{ [card.ticket.subUser?.ort, card.ticket.subUser?.straße].filter(Boolean).join(', ') || '—' }}</dd>
                    </div>
                    <div>
                        <dt class="text-muted-foreground text-xs">Zugewiesen an</dt>
                        <dd class="font-medium">
                            <template v-if="card.ticket.user?.username">{{ card.ticket.user.username }}</template>
                            <span v-else class="text-muted-foreground italic">Nicht zugewiesen</span>
                        </dd>
                    </div>
                    <div v-if="card.ticket.tel_number">
                        <dt class="text-muted-foreground text-xs">Telefon</dt>
                        <dd class="font-medium">{{ card.ticket.tel_number }}</dd>
                    </div>
                    <div v-if="card.ticket.custom_tel_number">
                        <dt class="text-muted-foreground text-xs">Aktuelle Rufnummer</dt>
                        <dd class="font-medium">{{ card.ticket.custom_tel_number }}</dd>
                    </div>
                    <div v-if="card.watchers.length" class="col-span-2 sm:col-span-3">
                        <dt class="text-muted-foreground text-xs">Beteiligte</dt>
                        <dd class="font-medium">{{ card.watchers.join(', ') }}</dd>
                    </div>
                </dl>

                <!-- type-specific fields -->
                <div class="border-t p-4 text-sm">
                    <!-- Neuer Mitarbeiter (read only; the password is not shown here) -->
                    <div v-if="card.viewKey === 'neuermitarbeiterticket'" class="grid grid-cols-2 gap-3 sm:grid-cols-3">
                        <div>
                            <span class="text-muted-foreground text-xs">Name</span>
                            <p class="font-medium">{{ card.ticket.employee_lastname ?? '' }}, {{ card.ticket.employee_firstname ?? '' }}</p>
                        </div>
                        <div>
                            <span class="text-muted-foreground text-xs">Beginnt am</span>
                            <p class="font-medium">{{ formatDate(card.ticket.employee_required_at) }}</p>
                        </div>
                        <div v-if="card.ticket.employee_finish_at">
                            <span class="text-muted-foreground text-xs">Endet zum</span>
                            <p class="font-medium" style="color: rgba(255, 0, 0, 0.6)">{{ formatDate(card.ticket.employee_finish_at) }}</p>
                        </div>
                        <div>
                            <span class="text-muted-foreground text-xs">Standort</span>
                            <p class="font-medium">
                                {{ [card.ticket.location?.place?.pnname, card.ticket.location?.address].filter(Boolean).join(', ') }}
                            </p>
                        </div>
                        <div v-if="card.ticket.position_employee">
                            <span class="text-muted-foreground text-xs">Position</span>
                            <p class="font-medium">{{ card.ticket.position_employee }}</p>
                        </div>
                        <div v-if="card.ticket.abteilung_employee">
                            <span class="text-muted-foreground text-xs">Abteilung</span>
                            <p class="font-medium">{{ card.ticket.abteilung_employee }}</p>
                        </div>
                        <div v-if="card.ticket.telephone_employee">
                            <span class="text-muted-foreground text-xs">Telefon</span>
                            <p class="font-medium">{{ card.ticket.telephone_employee }}</p>
                        </div>
                        <div v-if="card.ticket.replication">
                            <span class="text-muted-foreground text-xs">Berechtigungen wie bei</span>
                            <p class="font-medium">{{ card.ticket.replication.name ?? '' }}, {{ card.ticket.replication.vorname ?? '' }}</p>
                        </div>
                        <div v-if="card.ticket.employee_username">
                            <span class="text-muted-foreground text-xs">Benutzername</span>
                            <p class="font-medium">{{ card.ticket.employee_username }}</p>
                        </div>
                        <div v-if="card.ticket.employee_email">
                            <span class="text-muted-foreground text-xs">E-Mail</span>
                            <p class="font-medium break-all">{{ card.ticket.employee_email }}</p>
                        </div>
                        <div class="col-span-2 flex flex-wrap gap-3 sm:col-span-3">
                            <span v-if="isChecked(card.ticket.isplus)" class="inline-flex items-center gap-1 font-semibold">IS+ <Check class="h-4 w-4 text-green-600" /></span>
                            <span v-if="isChecked(card.ticket.outlook)" class="inline-flex items-center gap-1 font-semibold">Outlook <Check class="h-4 w-4 text-green-600" /></span>
                            <span v-for="m in employeeMailboxes(card.ticket)" :key="m" class="inline-flex items-center gap-1 font-medium">
                                {{ m }} <Check class="h-4 w-4 text-green-600" />
                            </span>
                        </div>
                    </div>

                    <!-- Neuer Teilnehmer: names only (no usernames / passwords here) -->
                    <div v-else-if="card.viewKey === 'neuerteilnehmerticket'" class="flex flex-col gap-2">
                        <p v-if="card.ticket.participant_required_at" class="font-medium">
                            Benötigt ab {{ formatDate(card.ticket.participant_required_at) }}
                        </p>
                        <p class="text-muted-foreground text-xs">{{ card.participants.length }} Teilnehmer</p>
                        <div v-if="card.participants.length" class="overflow-x-auto">
                            <table class="w-full text-sm">
                                <thead class="text-muted-foreground text-left text-xs">
                                    <tr>
                                        <th class="py-1 pr-3">Name</th>
                                        <th class="py-1 pr-3">Maßnahme</th>
                                        <th class="py-1">Standort</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y">
                                    <tr v-for="p in card.participants" :key="p.id">
                                        <td class="py-1 pr-3">{{ [p.vorname, p.nachname].filter(Boolean).join(' ') }}</td>
                                        <td class="py-1 pr-3">{{ p.course }}</td>
                                        <td class="py-1">{{ p.location }}</td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <!-- every other type: same fields as the ticket page -->
                    <TicketTypeFields
                        v-else
                        compact
                        :ticket="card.ticket"
                        :view-key="card.viewKey"
                        :ad="card.ad"
                        :tel-new-room="card.telNewRoom"
                        :tel-new-address="card.telNewAddress"
                    />
                </div>

                <div v-if="card.ticket.notizen" class="border-t p-4">
                    <strong class="text-sm" style="color: #661421">Beschreibung</strong>
                    <!-- eslint-disable-next-line vue/no-v-html -->
                    <div class="mt-1 text-sm break-words" v-html="safeHtml(card.ticket.notizen)"></div>
                </div>

                <!-- internal comments Controlling <-> IT (never shown to the creator) -->
                <div class="border-t p-4">
                    <ControllingComments
                        :ticket-id="card.ticket.id"
                        :comments="card.controllingComments"
                        :is-new="newComments.has(card.ticket.id)"
                    />
                </div>

                <footer class="text-muted-foreground mt-auto flex items-center justify-between gap-2 border-t px-4 py-2 text-xs">
                    <span class="inline-flex items-center gap-1" title="Kommentare zwischen Ersteller und IT im Ticket">
                        <MessageSquare class="h-3.5 w-3.5" />
                        {{ card.ticket.comments_count ?? 0 }} {{ (card.ticket.comments_count ?? 0) === 1 ? 'Kommentar' : 'Kommentare' }} im Ticket
                    </span>
                    <Link v-if="canOpen" :href="`/ticket/${card.ticket.id}`" class="text-primary inline-flex items-center gap-1 font-medium hover:underline">
                        Ticket öffnen <ExternalLink class="h-3.5 w-3.5" />
                    </Link>
                </footer>
            </article>
        </div>
    </div>
</template>
