<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('profile_refresh_attempts', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('profile_id')->constrained('profiles')->restrictOnDelete();
            $table->foreignId('account_id')->constrained('customer_accounts')->restrictOnDelete();
            $table->char('job_uuid', 36)->nullable();
            $table->unsignedSmallInteger('attempt');
            $table->string('outcome', 32);
            $table->unsignedSmallInteger('http_status')->nullable();
            $table->unsignedBigInteger('revision_seen')->nullable();
            $table->char('payload_sha256', 64)->nullable();
            $table->unsignedInteger('payload_bytes')->nullable();
            $table->string('payload_excerpt', 512)->nullable();
            $table->unsignedInteger('duration_ms');
            $table->unsignedBigInteger('peak_memory_bytes');
            $table->timestamp('created_at');

            $table->index(['profile_id', 'id'], 'profile_refresh_attempts_profile_index');
            $table->index(['account_id', 'created_at'], 'profile_refresh_attempts_account_index');
            $table->index(['outcome', 'created_at'], 'profile_refresh_attempts_outcome_index');
            $table->index('job_uuid', 'profile_refresh_attempts_job_index');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('profile_refresh_attempts');
    }
};
