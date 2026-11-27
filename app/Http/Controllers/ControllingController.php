<?php

namespace App\Http\Controllers;

use App\InvRoom;
use App\Location;
use App\Place;
use App\Ticket;
use App\User;
use App\Notifications\ControllingCommentNotification;
use App\Support\ControllingComments;
use App\Support\TicketAccess;
use App\Support\TicketMail;
use App\Support\TicketViewData;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

/**
 * "IT-Tickets je Standort" (/controlling/it-tickets?city=Erfurt), 2026-11-26.
 * Role Controlling (+ Super_Admin, who counts as every role), see
 * config/route_access.php. Members: Rollen & Berechtigungen > IT.
 *
 * - On top: every city with its number of OPEN IT tickets, incl. the ones
 *   marked "Vor Ort" (the IT city lists only show the Vor-Ort ones).
 * - Below: the tickets of the selected city as cards, oldest first, with
 *   everything the ticket page shows (type fields, description, device,
 *   room, status, priority, assignee, Beteiligte, number of comments).
 * - Read only. Passwords (Teilnehmer, Neuer Mitarbeiter) are not sent.
 * - Under each card: the internal comments between Controlling and IT
 *   (App\Support\ControllingComments) - the creator never sees them.
 *   ?ticket=123 scrolls to that card (links in the mails / "Neu für dich").
 *
 * City = Ort of the ticket's creator (users.ort), the same as the IT city
 * lists. Cities = ALL places, Erfurt included (2026-11-26 fix: the IT Vor-Ort
 * lists leave out place id 1 = Erfurt, where the IT sits; copied from there,
 * every Erfurt ticket landed in "Ohne Standort"). "Ohne Standort" now only
 * shows up when a creator's Ort really matches no place.
 */
class ControllingController extends Controller
{
    public const NO_CITY = 'Ohne Standort';

    public function itTickets(Request $request)
    {
        $cities = $this->cityCounts();
        $names = array_column($cities, 'name');

        $selected = (string) $request->query('city', '');
        if (! in_array($selected, $names, true)) {
            $first = collect($cities)->firstWhere('count', '>', 0);
            $selected = $first['name'] ?? ($names[0] ?? '');
        }

        $tickets = $selected !== '' ? $this->tickets($selected, $names) : [];

        return Inertia::render('Controlling/ItTickets', [
            'cities' => $cities,
            'city' => $selected,
            'total' => array_sum(array_column($cities, 'count')),
            'tickets' => $tickets,
            // only IT staff may open the ticket page (TicketAccess); the card links there for them
            'canOpen' => (bool) auth()->user()?->hasAnyRole(TicketAccess::IT_STAFF),
            // cards with unread Controlling comments ("Neu"); they count as read from now on
            'newCommentTicketIds' => $this->takeUnreadComments(array_map(fn ($c) => $c['ticket']->id, $tickets)),
            'focus' => (int) $request->query('ticket', 0) ?: null,
        ]);
    }

    /**
     * GET /controlling/it-tickets/ticket/{ticket}: link of the Controlling
     * comment mails / "Neu für dich" -> the city of the ticket with its card.
     */
    public function showTicket($ticket)
    {
        $model = Ticket::withTrashed()->with('subUser:id,ort')->findOrFail((int) $ticket);
        if ($model->trashed()) {
            $this->markRead([(int) $model->id]);

            return redirect()->route('controlling.it_tickets')
                ->with('error', 'Das IT-Ticket #'.$model->id.' ist bereits erledigt.');
        }

        $ort = mb_strtolower(trim((string) optional($model->subUser)->ort));
        $city = $ort !== ''
            ? Place::pluck('pnname')->first(fn ($name) => mb_strtolower(trim((string) $name)) === $ort)
            : null;

        return redirect()->route('controlling.it_tickets', ['city' => $city ?? self::NO_CITY, 'ticket' => $model->id]);
    }

    /** The user's unread Controlling-comment notifications (target controlling) of these tickets. */
    private function unreadComments(array $ticketIds)
    {
        $user = auth()->user();
        if (! $user || ! $ticketIds) {
            return collect();
        }
        $ids = array_map('intval', $ticketIds);

        return $user->unreadNotifications()
            ->where('type', ControllingCommentNotification::class)
            ->get()
            ->filter(fn ($n) => is_array($n->data)
                && ($n->data['target'] ?? 'ticket') === 'controlling'
                && in_array((int) ($n->data['id'] ?? 0), $ids, true));
    }

    /** ids of the tickets with unread comments; marks those notifications read */
    private function takeUnreadComments(array $ticketIds): array
    {
        $unread = $this->unreadComments($ticketIds);
        $ids = $unread->map(fn ($n) => (int) $n->data['id'])->unique()->values()->all();
        $unread->each(fn ($n) => $n->markAsRead());

        return $ids;
    }

    private function markRead(array $ticketIds): void
    {
        $this->unreadComments($ticketIds)->each(fn ($n) => $n->markAsRead());
    }

    /**
     * [{name, count, vorOrt}] per city in the usual order, + "Ohne Standort"
     * when there are such tickets. One grouped query.
     */
    private function cityCounts(): array
    {
        $rows = Ticket::query()
            ->leftJoin('users', 'users.id', '=', 'tickets.submitter')
            ->groupBy('users.ort')
            ->selectRaw('users.ort as ort, count(*) as n, sum(case when tickets.on_location is not null then 1 else 0 end) as vor_ort')
            ->get();

        $key = fn ($v) => mb_strtolower(trim((string) $v));
        $cities = [];
        foreach (Place::orderBy('id')->pluck('pnname') as $name) {
            $cities[$key($name)] = ['name' => (string) $name, 'count' => 0, 'vorOrt' => 0];
        }
        $none = ['name' => self::NO_CITY, 'count' => 0, 'vorOrt' => 0];
        foreach ($rows as $row) {
            $k = $key($row->ort);
            if ($k !== '' && isset($cities[$k])) {
                $cities[$k]['count'] += (int) $row->n;
                $cities[$k]['vorOrt'] += (int) $row->vor_ort;
            } else {
                $none['count'] += (int) $row->n;
                $none['vorOrt'] += (int) $row->vor_ort;
            }
        }

        $list = array_values($cities);
        if ($none['count'] > 0) {
            $list[] = $none;
        }

        return $list;
    }

    /** Open tickets of one city, oldest first, as card data. */
    private function tickets(string $city, array $cityNames): array
    {
        $query = Ticket::query()
            ->with([
                ...TicketViewData::RELATIONS,
                'participanttickettables:id,ticket_id,vorname,nachname,course,location',
                'watchers:users.id,users.vorname,users.name,users.username',
                'controllingComments.user:id,vorname,name,username',
            ])
            ->withCount('comments');

        if ($city === self::NO_CITY) {
            $known = array_values(array_diff($cityNames, [self::NO_CITY]));
            $knownIds = User::withTrashed()->whereIn('ort', $known)->pluck('id');
            $query->where(fn ($q) => $q->whereNull('submitter')->orWhereNotIn('submitter', $knownIds));
        } else {
            $query->whereIn('submitter', User::withTrashed()->where('ort', $city)->pluck('id'));
        }

        $tickets = $query->orderBy('created_at')->orderBy('id')->get();
        if ($tickets->isEmpty()) {
            return [];
        }

        // loaded once for all cards instead of per ticket
        $ids = $tickets->pluck('id')->all();
        $pcRows = DB::table('ticket_pcs')->whereIn('ticket_id', $ids)->orderBy('id')
            ->get(['ticket_id', 'inv_item_id', 'ad_computer_id', 'ad_device_id'])->groupBy('ticket_id');
        $rooms = InvRoom::whereIn('id', $tickets->pluck('tel_target_room')->filter()->unique()->all())
            ->get(['id', 'rname', 'altrname'])->keyBy('id');
        $addresses = Location::whereIn('id', $tickets->pluck('tel_target_place')->filter()->unique()->all())
            ->get(['id', 'address'])->keyBy('id');

        $viewerId = auth()->id() ? (int) auth()->id() : null;

        return $tickets->map(function (Ticket $ticket) use ($pcRows, $rooms, $addresses, $viewerId) {
            $controllingComments = ControllingComments::list($ticket->controllingComments, $viewerId);
            $participants = $ticket->participanttickettables
                ->map(fn ($p) => ['id' => $p->id, 'vorname' => $p->vorname, 'nachname' => $p->nachname, 'course' => $p->course, 'location' => $p->location])
                ->values();
            $watchers = $ticket->watchers->map(fn ($u) => TicketMail::person($u))->filter()->sort()->values();
            $ad = TicketViewData::ad($ticket, $pcRows->get($ticket->id, collect()));
            $telNewRoom = $rooms->get($ticket->tel_target_room);
            $telNewAddress = $addresses->get($ticket->tel_target_place);

            $ticket->unsetRelation('participanttickettables');
            $ticket->unsetRelation('watchers');
            $ticket->unsetRelation('controllingComments');
            // never on this page: passwords / login data of the ticket
            $ticket->makeHidden(['employee_password', 'password', 'admin_notes']);

            return [
                'ticket' => $ticket,
                'viewKey' => TicketViewData::viewKey($ticket),
                'ad' => $ad,
                'telNewRoom' => $telNewRoom,
                'telNewAddress' => $telNewAddress,
                'participants' => $participants,
                'watchers' => $watchers,
                // internal Controlling <-> IT comments (never shown to the creator)
                'controllingComments' => $controllingComments,
            ];
        })->values()->all();
    }
}
