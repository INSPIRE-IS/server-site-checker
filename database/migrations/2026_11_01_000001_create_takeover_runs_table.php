<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('takeover_runs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('status', 32)->index();
            $table->unsignedTinyInteger('progress')->default(0);
            $table->unsignedInteger('total_steps')->default(0);
            $table->unsignedInteger('completed_steps')->default(0);
            $table->json('summary')->nullable();
            $table->text('failure_reason')->nullable();
            $table->timestamp('started_at')->nullable()->index();
            $table->timestamp('completed_at')->nullable()->index();
            $table->timestamps();
        });

        Schema::create('takeover_inventory_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('takeover_run_id')->constrained()->cascadeOnDelete();
            $table->string('scope', 32)->index();
            $table->string('key', 96)->index();
            $table->string('status', 32)->index();
            $table->string('application_id')->nullable()->index();
            $table->string('application_name')->nullable();
            $table->integer('exit_code')->nullable();
            $table->unsignedInteger('duration_ms')->nullable();
            $table->mediumText('stdout')->nullable();
            $table->mediumText('stderr')->nullable();
            $table->json('data')->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();

            $table->unique(['takeover_run_id', 'application_id', 'key'], 'takeover_item_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('takeover_inventory_items');
        Schema::dropIfExists('takeover_runs');
    }
};
