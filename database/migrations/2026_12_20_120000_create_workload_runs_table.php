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
        Schema::create('workload_runs', function (Blueprint $table): void {
            $table->id();
            $table->string('mode', 16);
            $table->unsignedInteger('seed')->default(2026);
            $table->unsignedSmallInteger('busy_jobs')->default(40);
            $table->unsignedSmallInteger('calm_profiles')->default(10);
            $table->unsignedSmallInteger('rate_limit_seconds')->default(20);
            $table->unsignedSmallInteger('latency_min_ms')->default(50);
            $table->unsignedSmallInteger('latency_max_ms')->default(150);
            $table->unsignedTinyInteger('workers')->default(4);
            $table->unsignedBigInteger('busy_account_id');
            $table->unsignedBigInteger('calm_account_id');
            $table->unsignedInteger('completed_jobs')->default(0);
            $table->unsignedInteger('upstream_calls')->default(0);
            $table->timestamp('started_at');
            $table->timestamp('finished_at')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('workload_runs');
    }
};
