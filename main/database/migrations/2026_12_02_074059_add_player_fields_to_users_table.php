<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('nickname')->nullable();
            $table->decimal('height', 5, 2)->nullable();
            $table->string('team')->nullable();
            $table->string('group')->nullable();
            $table->string('status')->nullable();
            $table->integer('number')->nullable();
            $table->string('main_position')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn([
                'nickname',
                'height',
                'team',
                'group',
                'status',
                'number',
                'main_position',
            ]);
        });
    }
};