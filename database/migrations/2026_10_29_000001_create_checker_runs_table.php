<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('checker_runs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('type', 32)->index();
            $table->string('status', 32)->index();
            $table->unsignedTinyInteger('progress')->default(0);
            $table->unsignedInteger('total_checks')->default(0);
            $table->unsignedInteger('completed_checks')->default(0);
            $table->json('summary')->nullable();
            $table->text('failure_reason')->nullable();
            $table->timestamp('started_at')->nullable()->index();
            $table->timestamp('completed_at')->nullable()->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('checker_runs');
    }
};
