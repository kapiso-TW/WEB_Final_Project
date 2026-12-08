<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    // 預先放進去的常用訓練項目，使用者之後可以自己刪除或新增
    private array $items = [
        '熱身球操',
        '體能訓練',
        '發球',
        '接發球',
        '接嗆斯球',
        '接扣修正',
        '接小球',
        '攔網',
        '防守',
        '分位扣球',
        '分組對抗賽',
        '雙人聯防',
    ];

    public function up(): void
    {
        $now = now();

        $rows = array_map(fn ($name) => [
            'user_id'    => null,
            'name'       => $name,
            'created_at' => $now,
            'updated_at' => $now,
        ], $this->items);

        // 名稱已經存在的會自動略過，不會重複，也不會動到已有的資料
        DB::table('training_items')->insertOrIgnore($rows);
    }

    public function down(): void
    {
        // 只刪除還沒排進菜單的預設項目
        DB::table('training_items')
            ->whereIn('name', $this->items)
            ->whereNotIn('id', DB::table('training_sessions')->select('item_id'))
            ->delete();
    }
};
