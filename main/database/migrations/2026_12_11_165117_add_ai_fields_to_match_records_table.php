<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('match_records', function (Blueprint $table) {
            $table->char('data_hash', 64)->nullable();
            $table->longText('ai_analysis')->nullable();
            $table->timestamp('ai_analyzed_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('match_records', function (Blueprint $table) {
            $table->dropColumn([
                'data_hash',
                'ai_analysis',
                'ai_analyzed_at',
            ]);
        });
    }
};