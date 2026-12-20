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
        Schema::create('profiles', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('account_id')->constrained('customer_accounts')->restrictOnDelete();
            $table->string('username', 64);
            $table->string('display_name', 255)->nullable();
            $table->unsignedBigInteger('likes')->nullable();
            $table->unsignedBigInteger('revision')->nullable();
            $table->timestamp('last_attempted_at')->nullable();
            $table->timestamp('last_succeeded_at')->nullable();
            $table->timestamp('last_failed_at')->nullable();
            $table->string('last_failure_code', 64)->nullable();
            $table->string('last_failure_detail', 500)->nullable();
            $table->unsignedInteger('consecutive_failures')->default(0);
            $table->timestamp('next_refresh_due_at')->nullable();
            $table->timestamp('refresh_pending_since')->nullable();
            $table->timestamps();

            $table->unique(['account_id', 'username'], 'profiles_account_id_username_unique');
            $table->index(['refresh_pending_since', 'next_refresh_due_at', 'id'], 'profiles_due_index');
            $table->index('display_name', 'profiles_display_name_index');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('profiles');
    }
};
