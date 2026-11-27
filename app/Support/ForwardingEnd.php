<?php

namespace App\Support;

use App\Ticket;
use Carbon\Carbon;

/**
 * E-Mail-Weiterleitung with unknown end ("Bis: unbekannt", 2026-11-27).
 *
 * In the form (Tickets/Users/EmailForward.vue) the creator can tick
 * "Unbekannt" when it is not clear when the colleague is back: the ticket is
 * saved without a Bis date (forward_to_at NULL, forward_to_unknown = 1).
 * Such a forwarding counts as active (Dashboard lists, E-Mail-Weiterleitungen)
 * and is never "überfällig" until a date is entered.
 *
 * Who may enter the Bis date later (ForwardingEndController):
 * - the creator of the ticket (ticket page, Dashboard "Meine E-Mail-Weiterleitungen"),
 * - Sekretariat (really assigned) of the Standort of the person whose mails are
 *   forwarded - the same rule as their Dashboard table (Ort; Berlin also Straße),
 * - Super_Admin (ticket page, E-Mail-Weiterleitungen, Dashboard).
 * Only while the date is still unknown and the forwarding is not removed.
 */
class ForwardingEnd
{
    public const TYPE = 'Email Weiterleitung';

    /** Bis is still unknown (and the forwarding not removed yet). */
    public static function isUnknown(Ticket $t): bool
    {
        return $t->problem_type === self::TYPE
            && (bool) $t->forward_to_unknown
            && empty($t->forward_to_at)
            && empty($t->forward_removed_at);
    }

    public static function canSet(Ticket $t, $user): bool
    {
        if (! $user || ! self::isUnknown($t)) {
            return false;
        }
        if ($user->isSuperAdmin() || (int) $t->submitter === (int) $user->id) {
            return true;
        }

        return $user->hasAssignedRole('Sekretariat') && self::sameStandort($t, $user);
    }

    /** The forwarded person (forward_from) works at the user's Standort (Berlin: same Straße). */
    public static function sameStandort(Ticket $t, $user): bool
    {
        $from = $t->forwardFromUser;
        $norm = fn ($v) => mb_strtolower(trim((string) $v));
        if (! $from || $norm($user->ort) === '' || $norm($from->ort) !== $norm($user->ort)) {
            return false;
        }

        return $norm($user->ort) !== 'berlin' || $norm($from->getAttribute('straße')) === $norm($user->getAttribute('straße'));
    }

    /** Enters the Bis date (the forwarding gets "überfällig" for IT the day after). */
    public static function set(Ticket $t, Carbon $date, $user): void
    {
        $t->forward_to_at = $date->copy()->startOfDay();
        $t->forward_to_unknown = false;
        $t->forward_to_set_by = $user->id;
        $t->forward_to_set_at = now();
        $t->save();
    }
}
