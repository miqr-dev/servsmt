<?php

/*
|--------------------------------------------------------------------------
| Route access map (2026-09-28)
|--------------------------------------------------------------------------
|
| Which roles may use which URL. Enforced for every web request by
| App\Http\Middleware\EnforceRouteAccess. Before this, most pages were only
| HIDDEN (menu links), not protected - anyone logged in via Windows SSO could
| open e.g. the IT admin ticket lists by typing the URL.
|
| Keys: the route's URI as Laravel defines it (no leading slash, with its
| {parameters}), optionally prefixed by an HTTP method ("DELETE korso/{korso}").
| `*` is a wildcard ("settings/*"). The FIRST matching key wins, so specific
| entries must come before broader wildcard ones.
|
| Values: roles separated by "|"; the user needs any one of them.
| Super_Admin always passes (it counts as every role - App\User::hasRole).
|
| Routes NOT listed are open to every logged-in user (e.g. Meine Tickets,
| profile, comments, notifications, news checks). Pages that need an
| "owner OR staff" rule (ticket / Korso / Handwerk detail + restore) check
| that in their controller instead, because a role alone can't express it.
|
| Controllers that already had their own checks keep them (roles/users/
| permissions, settings index, matrix, inventory index,
| ticket picker, Teilnehmer Liste, Printmarketing Verwaltung).
*/

$IT_ADMIN = 'Super_Admin|admin';
$VERWALTUNG = 'Verwaltung';
$KORSO_STAFF = 'Korso_ma|Korso_Admin';
$KORSO_ADMIN = 'Korso_Admin';
$HW_STAFF = 'handwerk_admin|handwerk';
$HW_ADMIN = 'handwerk_admin';
$INV = 'INV';
$HR = 'HR';
$SUPER = 'Super_Admin';

return [

    // ─── IT tickets: admin side ─────────────────────────────────────────
    'opentickets' => $IT_ADMIN,
    'unassignedtickets' => $IT_ADMIN,
    'tickethistory' => $IT_ADMIN,
    'tickets/city/{cityName}' => $IT_ADMIN,
    'tickets/{userId?}' => $IT_ADMIN,
    'city/{city}/tickets/pdf' => $IT_ADMIN,
    'ticket.delete/{myTicket}' => $IT_ADMIN,      // Erledigt
    'ticket.delete2/{myTicket}' => $IT_ADMIN,     // Erledigt 2 (Neuer Mitarbeiter)
    'ticket.force_delete/{id}' => null,           // owner or IT admin - checked in controller (2026-11-03)
    'ticket/{ticket}/watchers' => null,           // Beteiligte: creator only - checked in controller (2026-11-12)
    'ticket/{ticket}/forward-end' => null,        // "Bis: unbekannt" eintragen: creator / Sekretariat / Super_Admin - controller (2026-11-27)
    'controlling/tickets/*' => 'Controlling|Super_Admin|admin',  // internal comments Controlling <-> IT (2026-11-26)
    'controlling/comments/*' => 'Controlling|Super_Admin|admin', // delete own internal comment
    'controlling/*' => 'Controlling',             // IT-Tickets je Standort, read only (2026-11-26); Super_Admin passes too
    'ticket/assignTo' => $IT_ADMIN,
    'ticket/priority' => $IT_ADMIN,
    'ticket/status' => $IT_ADMIN,
    'ticket/{ticketId}/forwarding-removed' => $IT_ADMIN,
    'ticket/admin_notes' => $IT_ADMIN,
    'ticket/employee_*' => $IT_ADMIN,
    'ticket/on_location*' => $IT_ADMIN,
    'ticket/set-reminder' => $IT_ADMIN,
    'participant.username' => $IT_ADMIN,
    'participants/create' => $IT_ADMIN,
    'POST participants' => $IT_ADMIN,              // store stub (unused)
    'participants/{participant}' => $IT_ADMIN,     // incl. DELETE from the ticket page
    'participants/{participant}/edit' => $IT_ADMIN,
    'participants/{participant}/swap-names' => $SUPER, // Teilnehmer Liste: Vor-/Nachname tauschen (2026-11-03)
    'participants/{participant}/username' => $SUPER,   // Teilnehmer Liste: Benutzername ändern (2026-11-03)
    // old per-person / per-city debug views
    'individual/*' => $SUPER,
    'mammach' => $SUPER,
    'basti' => $SUPER,
    'ara' => $SUPER,
    'rolf' => $SUPER,
    'berlin' => $SUPER,
    'chemnitz' => $SUPER,
    'dresden' => $SUPER,
    'leipzig' => $SUPER,
    'suhl' => $SUPER,
    'döbeln' => $SUPER,

    // ─── IT tickets: creating (Verwaltung = every employee) ──────────────
    'ticket.restore/{myTicket}' => null,          // owner or IT admin - checked in controller
    'ticket.*' => $VERWALTUNG,                    // all creation forms + their AJAX lookups
    'form_store' => $VERWALTUNG,
    'problem_type' => $VERWALTUNG,
    'dependant_forms' => $VERWALTUNG,
    'problem_type_machine' => $VERWALTUNG,
    'donwload_muster' => $VERWALTUNG,
    'ticket/address' => $VERWALTUNG,

    // ─── Korso ──────────────────────────────────────────────────────────
    'korso-dashboard' => $KORSO_STAFF,
    'dashboard/filter-tickets' => $KORSO_STAFF,
    'dashboard/mitarbeiter-suche' => $VERWALTUNG,
    'ad-inventory*' => $IT_ADMIN,                 // AD Räume & Computer + "Jetzt aktualisieren" (2026-10-05)
    'ad-locations*' => null,                      // AD room / PC pickers of the ticket forms - open (2026-10-09)
    'email-forwardings' => 'Super_Admin',           // E-Mail-Weiterleitungen page (2026-10-02)   // Mitarbeiter Info (Dashboard)
    'korso/{id}/details' => $KORSO_STAFF,
    'korso/assign' => $KORSO_STAFF,
    'korso/update-status/{id}' => $KORSO_STAFF,
    'korso/{korso}/done' => $KORSO_STAFF,
    'DELETE korso/{korso}' => $KORSO_STAFF,
    'korso/{id}/upload-attachment' => $KORSO_STAFF,
    'korso/{korso}/attachment/{attachment}' => $KORSO_STAFF,
    'korso/{id}/download-pdf' => $KORSO_STAFF,
    'korso/comments/*' => $KORSO_STAFF,           // internal notes
    'korso/force_delete/{id}' => $KORSO_ADMIN,
    'user-management' => $KORSO_ADMIN,
    'assign-role' => $KORSO_ADMIN,
    'remove-role' => $KORSO_ADMIN,
    'onlinemarketing_items*' => $KORSO_ADMIN,
    'zertifizierung_items*' => $KORSO_ADMIN,
    'sek-groups*' => $KORSO_ADMIN,
    'korso/{korso}/restore' => null,              // owner or Korso staff - controller
    'korso' => $VERWALTUNG,
    'printmarketing' => $VERWALTUNG,
    'onlinemarketing' => $VERWALTUNG,
    'zertifizierung' => $VERWALTUNG,
    'form_store_korso' => $VERWALTUNG,

    // ─── Handwerk ───────────────────────────────────────────────────────
    'handwerker/*' => $HW_STAFF,                  // per-city lists + ToDos
    'handwerk.delete/{myhandwerk}' => $HW_STAFF.'|Sekretariat',  // Erledigt - Sekretariat could in the old app too
    'handwerk/ajax-destroy/{id}' => $HW_STAFF,
    'handwerk/assignTo' => $HW_ADMIN,
    'handwerk/admin_notes' => $HW_ADMIN,
    'handwerk/{city}/open-tickets-pdf' => 'handwerk_admin|Sekretariat|handwerk', // handwerk: own city (controller)
    'handwerk.restore/{myhandwerk}' => null,      // owner or Handwerk staff - controller
    'handwerk' => $VERWALTUNG,
    'einrichtungsgegenstände' => $VERWALTUNG,
    'elektro' => $VERWALTUNG,
    'neustandort' => $VERWALTUNG,
    'reparatur_elektro' => $VERWALTUNG,
    'reparatur_mobiliar' => $VERWALTUNG,
    'modifikation' => $VERWALTUNG,
    'form_store_handwerk' => $VERWALTUNG,
    'my-handwerks-tickets' => $VERWALTUNG,
    'usertHandwerkicketshistory' => $VERWALTUNG,
    'room/list/{city?}' => $VERWALTUNG,
    'room/lists' => $VERWALTUNG,

    // ─── Inventory (item/listen stays open: the ticket forms use it) ────
    'sync' => $INV,
    'auto' => $INV,
    'search_missing_label' => $INV,
    'machinelist*' => $INV,
    'item/listen' => null,
    'item' => $INV,
    'item/*' => $INV,
    'item_man' => $INV,
    'item_move_*' => $INV,
    'dropzone/*' => $INV,
    'search' => $INV,
    'search_*' => $INV,                           // search_edit, search_check_*, search_move, … (NOT searchbyname)
    'isClassRoom' => $INV,
    'moveToTeil' => $INV,
    'invalid' => $INV,
    'print/*' => $INV,
    'printmissing/*' => $INV,
    'room_listen' => $INV,
    'room_inventur' => $INV,
    'room/inventur/*' => $INV,
    'inventur_store_final' => $INV,
    'auto_change_location' => $INV,
    'send_unordered_computers' => $INV,
    'print_inventur' => $INV,
    'inventoryblade' => $INV,

    // ─── Settings & admin tools (Super_Admin) ───────────────────────────
    'settings/firstpage/*' => $VERWALTUNG,          // own profile (Profil) - controller checks the id
    'settings/*' => $SUPER,
    'create_city' => $SUPER,
    'create_address' => $SUPER,
    'create_room' => $SUPER,
    'popup_update/1' => $SUPER,
    'newsbar_update/1' => $SUPER,
    'address' => 'Super_Admin|admin',
    'rooms' => 'Super_Admin|admin',
    'searchbyname' => 'Super_Admin|admin',
    'searchbyusername' => 'Super_Admin|admin',
    'reminders*' => $SUPER,
    'practice-companies*' => 'Terminal',          // Übungsfirmen: view; add / change / delete / export Super_Admin only (controller, 2026-10-12)

    // ─── HR ─────────────────────────────────────────────────────────────
    'rollen-uebersicht' => $SUPER,                 // Rollen & Berechtigungen > Übersicht (2026-10-11)
    'benutzer-suche' => $SUPER,                    // Rollen & Berechtigungen > Benutzer-Suche (2026-10-12)
    'handwerk-zustaendigkeiten*' => $SUPER,        // Rollen & Berechtigungen > Handwerk (2026-10-02)
    'korso-zustaendigkeiten*' => $SUPER,           // Rollen & Berechtigungen > Korso (2026-10-02)
    'it-zustaendigkeiten*' => $SUPER,              // Rollen & Berechtigungen > IT: Controlling members (2026-11-26)
    'role-members/*' => $SUPER,                    // add/remove role members on those pages
    'licenses*' => 'Super_Admin',                 // Lizenzen: Super_Admin only (2026-09-29)
    'terminations*' => $HR,
    'terminations.delete/{id}' => $HR,
    'employees*' => $HR,
];
