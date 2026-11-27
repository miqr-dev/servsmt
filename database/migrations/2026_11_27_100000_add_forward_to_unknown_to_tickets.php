<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * E-Mail-Weiterleitung with unknown end (2026-11-27, App\Support\ForwardingEnd).
 * - forward_to_unknown: "Bis: unbekannt" was ticked in the form; forward_to_at stays NULL
 *   until the creator, the Sekretariat of the Standort or a Super_Admin enters it.
 * - forward_to_set_by / forward_to_set_at: who entered the Bis date later, and when.
 * Additive only; every step checks first.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tickets', function (Blueprint $table) {
            if (! Schema::hasColumn('tickets', 'forward_to_unknown')) {
                $table->boolean('forward_to_unknown')->default(false)->after('forward_to_at');
            }
            if (! Schema::hasColumn('tickets', 'forward_to_set_by')) {
                $table->unsignedBigInteger('forward_to_set_by')->nullable()->after('forward_to_unknown');
            }
            if (! Schema::hasColumn('tickets', 'forward_to_set_at')) {
                $table->timestamp('forward_to_set_at')->nullable()->after('forward_to_set_by');
            }
        });
    }

    public function down(): void
    {
        Schema::table('tickets', function (Blueprint $table) {
            foreach (['forward_to_set_at', 'forward_to_set_by', 'forward_to_unknown'] as $col) {
                if (Schema::hasColumn('tickets', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
