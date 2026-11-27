<?php

use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * Role "Controlling" (2026-11-26): may open "IT-Tickets je Standort"
 * (/controlling/it-tickets, ControllingController) - all open IT tickets per
 * city, read only. Super_Admin passes too. Members are added / removed by
 * Super_Admin under Rollen & Berechtigungen > IT. Nobody gets it on day 1.
 */
return new class extends Migration
{
    public function up(): void
    {
        Role::findOrCreate('Controlling', 'web');
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        // keep the role and its assignments
    }
};
