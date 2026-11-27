<?php

namespace App\Support;

use App\Ticket;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * What the type-specific fields of an IT ticket need
 * (resources/js/lib/ticketViewFields.ts, components/tickets/TicketTypeFields.vue):
 * the view key and the AD room / computer context.
 *
 * Moved out of TicketController@show (2026-11-26) so the ticket page and
 * "IT-Tickets je Standort" (ControllingController) show the same values.
 */
class TicketViewData
{
    /** Relations the fields read (eager-load them, Inertia sends only loaded relations). */
    public const RELATIONS = [
        'subUser',
        'user',
        'invitem.invroom.location.place',
        'printer.invroom.location.place',
        'pcs.invroom.location.place',
        'location.place',
        'room',
        'gart',
        'replication',
        'forwardOnUser',
        'forwardFromUser',
        'forwardToSetByUser:id,vorname,name,username', // Bis entered later ("Bis: unbekannt", 2026-11-27)
        'ticket_status',
        'ticket_priority',
    ];

    /**
     * Key of the field group: the old Blade partial name, e.g.
     * "druckerfehlerticket" (see ticketViewFields.ts).
     */
    public static function viewKey(Ticket $ticket): string
    {
        return str_replace(' ', '', strtolower((string) $ticket->problem_type)).'ticket';
    }

    /**
     * AD room / computer (AD switch step 3, 2026-10-09). The page shows these
     * and falls back to the old inventory room / device when they are empty.
     *
     * @param  Collection|null  $pcRows  the ticket's ticket_pcs rows when already
     *                                   loaded for many tickets at once (else one query)
     */
    public static function ad(Ticket $ticket, ?Collection $pcRows = null): array
    {
        $pcRows ??= DB::table('ticket_pcs')->where('ticket_id', $ticket->id)->orderBy('id')
            ->get(['inv_item_id', 'ad_computer_id', 'ad_device_id']);

        return [
            'computer' => AdLocation::computer($ticket->ad_computer_id),
            'room' => AdLocation::room($ticket->ad_room_id),
            // devices that are not in AD (phone, beamer, printer): AD room of their old room
            'itemRoom' => AdLocation::room(optional(optional($ticket->invitem)->invroom)->ad_ou_id),
            'printerRoom' => AdLocation::room(optional(optional($ticket->printer)->invroom)->ad_ou_id),
            // move target (PC / printer / phone "Standort ändern"), step 4
            'targetRoom' => AdLocation::room($ticket->ad_target_room_id),
            // PCs of "PC Standort ändern": AD name, else the old item (rows can have either)
            'pcList' => $pcRows->map(function ($row) use ($ticket) {
                $adPc = AdLocation::computer($row->ad_computer_id);
                $userPc = $adPc ? null : AdLocation::device($row->ad_device_id);
                $old = $ticket->pcs->firstWhere('id', $row->inv_item_id);

                return [
                    'name' => $adPc['name'] ?? ($userPc ? $userPc['name'].' (vom Benutzer angegeben)' : ($old->gname ?? $old->invnr ?? '?')),
                    'deleted' => $adPc['deleted'] ?? ($userPc['deleted'] ?? false),
                ];
            })->values(),
            // devices added in the app ("Gerät hinzufügen", 2026-10-09)
            'device' => AdLocation::device($ticket->ad_device_id),
            'pcDevice' => AdLocation::device($ticket->ad_pc_device_id),
        ];
    }
}
