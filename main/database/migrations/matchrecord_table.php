<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('match_records', function (Blueprint $table) {
            $table->id();
            $table->string('team');
            $table->string('opponent_name');
            $table->integer('sets_count')->default(1);
            $table->integer('our_score')->default(0);
            $table->integer('opponent_score')->default(0);
            $table->json('players_stats')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('match_records');
    }
};