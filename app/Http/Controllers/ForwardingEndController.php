<?php

namespace App\Http\Controllers;

use App\Ticket;
use App\Support\ForwardingEnd;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

/**
 * Enter the Bis date of an E-Mail-Weiterleitung that was saved with
 * "Bis: unbekannt" (2026-11-27). Who may: App\Support\ForwardingEnd::canSet
 * (creator, Sekretariat of the Standort, Super_Admin). Works on done
 * (Erledigt) tickets too - the forwarding itself is still active.
 */
class ForwardingEndController extends Controller
{
    /** POST /ticket/{ticket}/forward-end {forward_to_at: "2026-12-15"} */
    public function update(Request $request, $ticket)
    {
        $model = Ticket::withTrashed()->with('forwardFromUser')->findOrFail((int) $ticket);
        abort_unless($model->problem_type === ForwardingEnd::TYPE, 404);
        if (! ForwardingEnd::isUnknown($model)) {
            throw ValidationException::withMessages(['forward_to_at' => 'Das Bis-Datum ist bereits eingetragen oder die Weiterleitung wurde schon aufgehoben.']);
        }
        abort_unless(ForwardingEnd::canSet($model, $request->user()), 403, 'Nur der Ersteller, das Sekretariat des Standorts oder ein Super_Admin kann das Bis-Datum eintragen.');

        $request->validate(
            ['forward_to_at' => 'required|date_format:Y-m-d'],
            ['forward_to_at.required' => 'Bitte ein Bis-Datum wählen.', 'forward_to_at.date_format' => 'Ungültiges Datum.']
        );
        $date = Carbon::createFromFormat('Y-m-d', $request->forward_to_at)->startOfDay();
        if ($model->forward_required_at && $date->lt($model->forward_required_at->copy()->startOfDay())) {
            throw ValidationException::withMessages(['forward_to_at' => 'Das Bis-Datum darf nicht vor dem Beginn ('.$model->forward_required_at->format('d.m.Y').') liegen.']);
        }

        ForwardingEnd::set($model, $date, $request->user());

        return back()->with('success', 'Bis-Datum eingetragen: '.$date->format('d.m.Y').'.');
    }
}
