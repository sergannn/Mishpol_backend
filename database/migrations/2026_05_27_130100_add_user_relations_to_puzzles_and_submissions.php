<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('puzzles', function (Blueprint $table): void {
            $table->foreignId('created_by')->nullable()->after('id')->constrained('users')->nullOnDelete();
        });

        Schema::table('puzzle_submissions', function (Blueprint $table): void {
            $table->foreignId('user_id')->nullable()->after('puzzle_id')->constrained('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('puzzle_submissions', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('user_id');
        });

        Schema::table('puzzles', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('created_by');
        });
    }
};
