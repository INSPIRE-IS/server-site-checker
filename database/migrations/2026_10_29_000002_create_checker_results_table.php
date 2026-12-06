<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('checker_results', function (Blueprint $table) {
            $table->id();
            $table->foreignId('checker_run_id')->constrained()->cascadeOnDelete();
            $table->string('scope', 32)->index();
            $table->string('check_key', 96);
            $table->string('status', 32)->index();
            $table->string('application_id', 96)->nullable()->index();
            $table->string('application_name')->nullable();
            $table->integer('exit_code')->nullable();
            $table->unsignedInteger('duration_ms')->nullable();
            $table->unsignedSmallInteger('http_status_code')->nullable()->index();
            $table->unsignedSmallInteger('redirect_count')->nullable();
            $table->unsignedInteger('response_time_ms')->nullable();
            $table->boolean('has_pending_migrations')->nullable()->index();
            $table->text('final_url')->nullable();
            $table->longText('stdout')->nullable();
            $table->longText('stderr')->nullable();
            $table->json('data')->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();

            $table->index(['checker_run_id', 'scope']);
            $table->index(['checker_run_id', 'application_id']);
            $table->index(['checker_run_id', 'check_key']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('checker_results');
    }
};
