<?php

namespace App\Http\Controllers;

use App\Ticket;
use App\TicketControllingComment;
use App\Support\ControllingComments;
use Illuminate\Http\Request;

/**
 * Internal comments between Controlling and IT (2026-11-26), see
 * App\Support\ControllingComments. IT staff + Controlling only
 * (route_access + the check here). JSON for components/tickets/ControllingComments.vue.
 */
class ControllingCommentController extends Controller
{
    /** POST /controlling/tickets/{ticket}/comments {comment} -> the new comment */
    public function store(Request $request, $ticket)
    {
        $user = $request->user();
        abort_unless(ControllingComments::allowed($user), 403, 'Nur IT und Controlling.');
        $data = $request->validate([
            'comment' => 'required|string|max:'.ControllingComments::MAX_LENGTH,
        ], [
            'comment.required' => 'Bitte einen Kommentar schreiben.',
            'comment.max' => 'Der Kommentar ist zu lang (höchstens '.ControllingComments::MAX_LENGTH.' Zeichen).',
        ]);
        $text = trim(str_replace("\r\n", "\n", $data['comment']));
        abort_if($text === '', 422, 'Bitte einen Kommentar schreiben.');

        $model = Ticket::withTrashed()->findOrFail((int) $ticket);
        $comment = ControllingComments::add($model, $user, $text);

        return response()->json(ControllingComments::toArray($comment, (int) $user->id));
    }

    /** POST /controlling/comments/{comment}/delete - own comments only */
    public function destroy(Request $request, $comment)
    {
        $user = $request->user();
        abort_unless(ControllingComments::allowed($user), 403, 'Nur IT und Controlling.');
        $model = TicketControllingComment::findOrFail((int) $comment);
        abort_unless((int) $model->user_id === (int) $user->id, 403, 'Nur eigene Kommentare können gelöscht werden.');
        $model->delete();

        return response()->json(['deleted' => true]);
    }
}
