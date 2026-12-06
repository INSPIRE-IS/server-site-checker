<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('checker_runs', function (Blueprint $table): void {
            $table->string('profile', 32)->default('full')->after('type')->index();
        });
    }

    public function down(): void
    {
        Schema::table('checker_runs', function (Blueprint $table): void {
            $table->dropIndex(['profile']);
            $table->dropColumn('profile');
        });
    }
};
