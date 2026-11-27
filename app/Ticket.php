<?php

namespace App;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Concerns\Commentable;

class Ticket extends Model
{
  use SoftDeletes;
  use Commentable;

  // Eloquent snake_cases relation keys by default when a model is
  // serialized to array/JSON (Model::$snakeAttributes, inherited as true) -
  // e.g. the subUser() relation below would come back as "sub_user" in the
  // Inertia props, not "subUser". Every Vue page for this module (Tickets/
  // AdminList.vue, Tickets/UserTickets.vue, Tickets/UserTicketsHistory.vue,
  // Dashboard.vue's forwarding tables) was written expecting the relation
  // methods' own camelCase names (subUser, forwardOnUser, forwardFromUser,
  // forwardRemovedByUser, specialComments), so without this override those
  // props were silently always undefined - same bug, same fix as
  // App\Korso's $snakeAttributes override (see that model's comment).
  public static $snakeAttributes = false;

  protected $casts = [
    'created_at' => 'datetime',
    'updated_at' => 'datetime',
    'deleted_at' => 'datetime',
    'participant_required_at' => 'datetime',
    'forward_required_at' => 'datetime',
    'forward_to_at' => 'datetime',
    'forward_to_unknown' => 'boolean', // "Bis: unbekannt" (2026-11-27, App\Support\ForwardingEnd)
    'forward_to_set_at' => 'datetime',
    'forward_removed_at' => 'datetime',
    'employee_required_at' => 'datetime',
    'employee_finish_at' => 'datetime',
  ];

  public $fillable = ['name_participant', 'vorname_participant', 'course_participant', 'notes_participant'];

  public function user()
  {
    return $this->belongsTo('App\User', 'assignedTo', 'id')->withTrashed(); // include removed (soft-deleted) users - see app/Support/Notify.php
  }
  public function subUser()
  {
    return $this->belongsTo('App\User', 'submitter', 'id')->withTrashed();
  }

  /**
   * Beteiligte (2026-11-12, App\Support\TicketWatchers): colleagues the
   * creator added. Removed (soft-deleted) users are left out.
   */
  public function watchers()
  {
    return $this->belongsToMany('App\User', 'ticket_watchers', 'ticket_id', 'user_id')->withTimestamps();
  }

  /**
   * Internal comments between Controlling and IT (2026-11-26,
   * App\Support\ControllingComments) - never shown to the creator.
   */
  public function controllingComments()
  {
    return $this->hasMany('App\TicketControllingComment', 'ticket_id')->orderBy('created_at')->orderBy('id');
  }

  /**
   * "Meine Tickets": created by, assigned to, or Beteiligte(r) of the user.
   * assignedTo is a VARCHAR, so it is compared with a string (index use).
   */
  public function scopeMine($query, $userId)
  {
    $userId = (int) $userId;

    return $query->where(function ($q) use ($userId) {
      $q->where('submitter', $userId)
        ->orWhere('assignedTo', (string) $userId)
        ->orWhereIn('id', function ($sub) use ($userId) {
          $sub->select('ticket_id')->from('ticket_watchers')->where('user_id', $userId);
        });
    });
  }
  public function invitem()
  {
    return $this->belongsTo('App\InvItems', 'gname_id', 'id');
  }
  public function printer()
  {
    return $this->belongsTo('App\InvItems', 'printer_name', 'invnr');
  }
  public function ticket_status()
  {
    return $this->belongsTo('App\TicketStatus', 'ticket_status_id', 'id');
  }
  public function ticket_priority()
  {
    return $this->belongsTo('App\TicketPriority', 'priority_id', 'id');
  }
  public function gart()
  {
    return $this->belongsTo('App\Gart', 'gart_id', 'id');
  }
  public function location()
  {
    return $this->belongsTo('App\Location', 'location_id', 'id');
  }
  public function room()
  {
    return $this->belongsTo('App\InvRoom', 'room_id', 'id');
  }
  public function replication()
  {
    return $this->belongsTo('App\User', 'replication_id', 'id')->withTrashed(); // include removed (soft-deleted) users - see app/Support/Notify.php
  }

  public function pcs()
  {
    return $this->belongsToMany('App\InvItems', 'ticket_pcs', 'ticket_id', 'inv_item_id')->withTimestamps();
  }

  public function participanttickettables()
  {
    return $this->hasMany('App\ParticipantTicketTable', 'ticket_id');
  }

  function getFormattedParticipantRequiredAtAttribute()
  {
    return $this->participant_required_at->format('d-m-Y');
  }
  function getFormattedEmployeeRequiredAtAttribute()
  {
    return $this->participant_required_at->format('d-m-Y');
  }
  public function reminders()
  {
    return $this->hasMany(Reminder::class);
  }

  public function forwardOnUser()
  {
    return $this->belongsTo('App\User', 'forward_on', 'id')->withTrashed();
  }

  public function forwardFromUser()
  {
    return $this->belongsTo('App\User', 'forward_from', 'id')->withTrashed();
  }

  public function forwardRemovedByUser()
  {
    return $this->belongsTo('App\User', 'forward_removed_by', 'id')->withTrashed();
  }

  /** who entered the Bis date later ("Bis: unbekannt", 2026-11-27) */
  public function forwardToSetByUser()
  {
    return $this->belongsTo('App\User', 'forward_to_set_by', 'id')->withTrashed();
  }


  // AD room / computer (2026-10-05, step 2 - see App\Support\AdInventoryLinker).
  // withTrashed: a room/computer removed from AD still shows on old tickets.
  public function adRoom()
  {
    return $this->belongsTo(AdOu::class, 'ad_room_id')->withTrashed();
  }

  public function adComputer()
  {
    return $this->belongsTo(AdComputer::class, 'ad_computer_id')->withTrashed();
  }

  // devices added in the app (2026-10-09): printer / phone / projector, and a PC not in AD
  public function adDevice()
  {
    return $this->belongsTo(AdDevice::class, 'ad_device_id')->withTrashed();
  }

  public function adPcDevice()
  {
    return $this->belongsTo(AdDevice::class, 'ad_pc_device_id')->withTrashed();
  }
}
