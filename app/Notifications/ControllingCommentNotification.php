<?php

namespace App\Notifications;

use App\Support\MailText;
use App\Support\Notify;
use App\Support\TicketMail;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

/**
 * New internal comment between Controlling and IT on an IT ticket
 * (2026-11-26, App\Support\ControllingComments decides who gets it).
 * Never sent to the ticket's creator / Beteiligte.
 *
 * Payload: title "Controlling-Kommentar", id (ticket), comment_id,
 * problem_type, comment (plain text), commenter (name), side (it | controlling),
 * target: controlling (link to the card on "IT-Tickets je Standort"; since
 * 2026-12-07 for every recipient, IT too) | ticket (older notifications only:
 * link to the ticket page). NotificationFeed / NotificationLookup map it to
 * the kind "controlling" or "ticket" by target.
 *
 * Mail: "[IT #123] PC-Probleme – Kommentar von Controlling (Erika Muster)"
 *       or "… – Antwort der IT (Max Mustermann)".
 */
class ControllingCommentNotification extends Notification
{
    use Queueable;

    protected array $data;

    /** who triggered it (TicketMail::actor) */
    protected $actor;

    public function __construct(array $data)
    {
        $this->data = $data;
        $this->actor = TicketMail::actor();
    }

    public function via($notifiable)
    {
        if (Notify::isRemoved($notifiable) || Notify::isActor($notifiable, $this->actor)) {
            return [];
        }

        return ['mail', 'database'];
    }

    public static function controllingUrl($ticketId): string
    {
        $base = rtrim((string) config('mail.ticket_link_base', TicketMail::BASE_URL), '/');

        return $base.'/controlling/it-tickets/ticket/'.$ticketId;
    }

    public function toMail($notifiable)
    {
        $d = $this->data;
        $id = $d['id'];
        $who = trim((string) ($d['commenter'] ?? '')) ?: 'Jemand';
        $fromIt = ($d['side'] ?? '') === 'it';
        $model = TicketMail::model('IT', $id);
        $title = trim((string) ($model->problem_type ?? $d['problem_type'] ?? ''));
        $event = $fromIt ? 'Antwort der IT ('.$who.')' : 'Kommentar von Controlling ('.$who.')';
        $ticket = TicketMail::label('IT').' <strong>#'.MailText::e((string) $id).'</strong>'
            .($title !== '' ? ' „'.MailText::e($title).'“' : '');
        $url = ($d['target'] ?? 'ticket') === 'controlling' ? self::controllingUrl($id) : TicketMail::url('IT', $id);

        return TicketMail::message('IT', $id, $title, $event)
            ->line(MailText::p('<strong>'.MailText::e($who).'</strong> ('.($fromIt ? 'IT' : 'Controlling').') hat einen internen Kommentar zum '.$ticket.' geschrieben:'))
            ->line(MailText::block($d['comment'] ?? '', true))
            ->line(MailText::p('<em>Nur für IT und Controlling. Der Ersteller des Tickets sieht diesen Kommentar nicht und wird nicht benachrichtigt.</em>'))
            ->line(TicketMail::facts('IT', $id, $model, $title, TicketMail::submitterName($model)))
            ->action('Ticket öffnen', $url);
    }

    public function toDatabase($notifiable)
    {
        return [
            'title' => $this->data['title'] ?? 'Controlling-Kommentar',
            'id' => $this->data['id'],
            'comment_id' => $this->data['comment_id'] ?? null,
            'problem_type' => $this->data['problem_type'] ?? null,
            'commenter' => $this->data['commenter'] ?? null,
            'target' => $this->data['target'] ?? 'ticket',
        ];
    }
}
