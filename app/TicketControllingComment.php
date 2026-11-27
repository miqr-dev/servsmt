<?php

namespace App;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Internal comment between Controlling and IT on an IT ticket (2026-11-26).
 * Never shown to the ticket's creator or Beteiligte. See App\Support\ControllingComments.
 */
class TicketControllingComment extends Model
{
    use SoftDeletes;

    protected $fillable = ['ticket_id', 'user_id', 'side', 'comment'];

    public function user()
    {
        return $this->belongsTo(User::class)->withTrashed(); // removed users keep their name on old comments
    }

    public function ticket()
    {
        return $this->belongsTo(Ticket::class)->withTrashed();
    }
}
