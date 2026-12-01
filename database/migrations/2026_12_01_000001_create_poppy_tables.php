<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Poppy Stage 1 tables (2026-12-01): unattributed feedback reports
 * (Poppy §9.3) and Session-presence measurement rows. Additive
 * only; no existing table is touched.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('poppy_feedback', function (Blueprint $table) {
            $table->id();
            $table->string('task', 200);
            $table->text('description');
            $table->timestamp('created_at')->nullable();
        });

        Schema::create('poppy_sessions', function (Blueprint $table) {
            $table->id();
            $table->bigInteger('received_at');
            $table->string('path', 200);
            $table->string('method', 10);
            $table->string('poppy_version', 20)->nullable();
            $table->string('sid_hash', 64)->nullable();
            $table->string('user_agent', 200)->nullable();
            $table->timestamp('created_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('poppy_sessions');
        Schema::dropIfExists('poppy_feedback');
    }
};
