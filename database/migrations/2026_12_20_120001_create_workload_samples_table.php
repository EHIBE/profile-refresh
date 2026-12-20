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
        Schema::create('workload_samples', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('workload_run_id')->constrained('workload_runs')->cascadeOnDelete();
            $table->timestamp('sampled_at');
            $table->unsignedInteger('oldest_pending_age_ms')->nullable();
            $table->unsignedInteger('pending_count');
            $table->unsignedInteger('completed_jobs');

            $table->index(['workload_run_id', 'sampled_at'], 'workload_samples_run_index');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('workload_samples');
    }
};
