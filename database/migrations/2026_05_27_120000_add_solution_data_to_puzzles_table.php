<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('puzzles', function (Blueprint $table): void {
            $table->json('solution_data')->nullable()->after('board_data');
        });
    }

    public function down(): void
    {
        Schema::table('puzzles', function (Blueprint $table): void {
            $table->dropColumn('solution_data');
        });
    }
};
