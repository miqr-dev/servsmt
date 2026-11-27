<?php

namespace App\Http\Controllers;

use App\Support\RoleMembers;
use Inertia\Inertia;

/**
 * Rollen & Berechtigungen > IT (/it-zustaendigkeiten), Super_Admin only
 * (role:Super_Admin route group + route_access), 2026-11-26.
 * - Controlling: may open "IT-Tickets je Standort" (/controlling/it-tickets),
 *   read only. Members are added / removed here (RoleMembersCard ->
 *   RoleMemberController, RoleMembers::MANAGED).
 */
class ItResponsibilityController extends Controller
{
    public function index()
    {
        return Inertia::render('Roles/ItResponsibilities', [
            'controlling' => RoleMembers::of('Controlling'),
            'users' => RoleMembers::allUsers(),
        ]);
    }
}
