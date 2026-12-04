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
            $table->string('team')->nullable();                           // 所屬隊伍（如：東海資工）
            $table->date('match_date');                                   // 比賽日期
            $table->string('tournament')->nullable();                     // 盃賽名稱（如：系際盃）
            $table->string('round_tag')->nullable();                      // 賽制標籤（如：決賽、4強）
            $table->string('category')->nullable();                       // 組別（如：男排 A隊）
            $table->string('opponent');                                   // 對戰對手（原 opponent_name）
            $table->unsignedTinyInteger('sets_won')->default(0);          // 我方勝局（取代 sets_count）
            $table->unsignedTinyInteger('sets_lost')->default(0);         // 我方敗局
            $table->unsignedSmallInteger('total_score_us')->default(0);   // 整場總得分（原 our_score）
            $table->unsignedSmallInteger('total_score_them')->default(0); // 整場總失分（原 opponent_score）
            $table->json('sets_data');                                    // 包入第1~3局小比分與球員6項數據（原 players_stats）
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('match_records');
    }
};