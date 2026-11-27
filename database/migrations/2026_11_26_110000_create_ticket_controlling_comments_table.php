<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Internal comments between Controlling and IT on IT tickets (2026-11-26,
 * App\Support\ControllingComments). Separate from the normal ticket
 * comments: the creator (and the Beteiligte) never see them and are never
 * notified. side = who wrote it: "it" (Super_Admin / admin) or "controlling".
 * Rows go with the ticket when it is deleted for good. Additive only.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('ticket_controlling_comments')) {
            return;
        }
        Schema::create('ticket_controlling_comments', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('ticket_id');
            $table->unsignedBigInteger('user_id')->nullable();
            $table->string('side', 20); // it | controlling
            $table->text('comment');
            $table->timestamps();
            $table->softDeletes();
            $table->index(['ticket_id', 'created_at']);
            $table->foreign('ticket_id')->references('id')->on('tickets')->onDelete('cascade');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ticket_controlling_comments');
    }
};
