<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * ERP Copilot (tenant DB): one row per question or voice note, for the monthly cap and the cost.
 * The question, the answer and the audio are never stored. `month` is the shop's business month.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('copilot_usages')) {
            return;
        }

        Schema::create('copilot_usages', function (Blueprint $table) {
            $table->id();
            $table->char('month', 7);
            $table->string('kind', 20);
            $table->string('status', 20);
            $table->unsignedBigInteger('user_id')->nullable()->index();
            $table->string('model', 100)->nullable();
            $table->unsignedInteger('input_tokens')->nullable();
            $table->unsignedInteger('output_tokens')->nullable();
            $table->unsignedInteger('duration_ms')->nullable();
            $table->unsignedSmallInteger('unverified_figures')->default(0);
            $table->timestamps();

            $table->index(['month', 'kind', 'status'], 'idx_copilot_usages_month');
            $table->foreign('user_id', 'fk_copilot_usages_user')->references('id')->on('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('copilot_usages');
    }
};
