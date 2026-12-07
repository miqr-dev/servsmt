<?php

namespace App\Support;

use App\Notifications\ControllingCommentNotification;
use App\Ticket;
use App\TicketControllingComment;
use App\User;
use Illuminate\Support\Collection;

/**
 * Internal comments between Controlling and IT on IT tickets (2026-11-26).
 *
 * Shown and written ONLY under the cards of "IT-Tickets je Standort"
 * (Controlling/ItTickets.vue) - not on the normal ticket page (decision
 * 2026-12-07; until then IT also had a box on Tickets/Show.vue).
 * Stored in ticket_controlling_comments, NOT in the normal comments.
 *
 * Who sees / writes them: IT staff (Super_Admin, admin) and role Controlling.
 * The ticket's creator and the Beteiligte never see them and are never
 * notified (unless they are IT or Controlling themselves).
 *
 * Notifications (mail + in-app, ControllingCommentNotification), never the writer:
 * - Controlling wrote: the assignee, or all Super_Admin when nobody is
 *   assigned; + the other Controlling people who already wrote on the ticket.
 * - IT wrote: the Controlling people who wrote on the ticket (nobody yet:
 *   every member of Controlling); + the assignee and the other IT people who
 *   wrote on the ticket.
 * Every recipient is linked to the card on "IT-Tickets je Standort"
 * (data.target "controlling"; Super_Admin may open that page too). Older
 * notifications may still have target "ticket" (link to the ticket page).
 */
class ControllingComments
{
    public const ROLE = 'Controlling';

    public const MAX_LENGTH = 5000;

    /** May see and write the internal comments (Super_Admin passes). */
    public static function allowed($user): bool
    {
        return (bool) $user && $user->hasAnyRole([...TicketAccess::IT_STAFF, self::ROLE]);
    }

    /** "it" for IT staff, else "controlling" */
    public static function sideOf($user): string
    {
        return $user && $user->hasAnyRole(TicketAccess::IT_STAFF) ? 'it' : 'controlling';
    }

    /** One comment for the page. */
    public static function toArray(TicketControllingComment $c, ?int $viewerId): array
    {
        return [
            'id' => (int) $c->id,
            'user_id' => $c->user_id ? (int) $c->user_id : null,
            'name' => TicketMail::person($c->user) ?: 'Unbekannt',
            'side' => $c->side === 'it' ? 'it' : 'controlling',
            'comment' => (string) $c->comment,
            'created_at' => optional($c->created_at)->toIso8601String(),
            'mine' => $viewerId !== null && (int) $c->user_id === $viewerId,
        ];
    }

    /** All comments of a loaded collection (relation controllingComments with user). */
    public static function list(Collection $comments, ?int $viewerId): array
    {
        return $comments->map(fn ($c) => self::toArray($c, $viewerId))->values()->all();
    }

    /** Comments of one ticket (not used on a page at the moment). */
    public static function forTicket(Ticket $ticket, ?int $viewerId): array
    {
        return self::list($ticket->controllingComments()->with('user:id,vorname,name,username')->get(), $viewerId);
    }

    public static function add(Ticket $ticket, User $writer, string $text): TicketControllingComment
    {
        $comment = TicketControllingComment::create([
            'ticket_id' => $ticket->getKey(),
            'user_id' => $writer->id,
            'side' => self::sideOf($writer),
            'comment' => $text,
        ]);
        $comment->setRelation('user', $writer);

        self::notify($ticket, $comment, $writer);

        return $comment;
    }

    /** Mail + in-app entry to the other side (and the others in the thread). */
    private static function notify(Ticket $ticket, TicketControllingComment $comment, User $writer): void
    {
        $authors = TicketControllingComment::where('ticket_id', $ticket->getKey())
            ->whereNotNull('user_id')
            ->get(['user_id', 'side']);
        $authorsOf = fn (string $side) => User::whereIn('id', $authors->where('side', $side)->pluck('user_id')->unique()->all())->get();
        $assignee = $ticket->assignedTo ? User::find($ticket->assignedTo) : null;

        if ($comment->side === 'controlling') {
            $users = collect($assignee ? [$assignee] : User::role('Super_Admin')->get())
                ->merge($authorsOf('controlling'));
        } else {
            $controlling = $authorsOf('controlling');
            if ($controlling->isEmpty()) {
                $controlling = User::role(self::ROLE)->get();
            }
            $users = $controlling->merge($assignee ? [$assignee] : [])->merge($authorsOf('it'));
        }

        $users = $users->filter()
            ->reject(fn ($u) => (int) $u->id === (int) $writer->id)
            ->unique('id')
            ->values();

        $base = [
            'title' => 'Controlling-Kommentar',
            'id' => $ticket->getKey(),
            'comment_id' => $comment->getKey(),
            'problem_type' => $ticket->problem_type,
            'comment' => $comment->comment,
            'commenter' => TicketMail::person($writer),
            'side' => $comment->side,
        ];
        foreach ($users as $user) {
            // the comments live only on "IT-Tickets je Standort" (2026-12-07), for IT too
            Notify::send($user, new ControllingCommentNotification($base + ['target' => 'controlling']));
        }
    }
}
