<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('match_records', function (Blueprint $table) {
            $table->dropColumn([
                'created_at',
                'updated_at',
                'ai_analyzed_at',
            ]);
        });
    }

    public function down(): void
    {
        Schema::table('match_records', function (Blueprint $table) {
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();
            $table->timestamp('ai_analyzed_at')->nullable();
        });
    }
};