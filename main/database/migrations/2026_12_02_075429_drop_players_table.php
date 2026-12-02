<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::dropIfExists('players');
    }

    public function down(): void
    {
        Schema::create('players', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('nickname')->nullable();
            $table->decimal('height', 5, 2)->nullable();
            $table->string('team')->nullable();
            $table->string('group')->nullable();
            $table->string('status')->nullable();
            $table->integer('number')->nullable();
            $table->string('main_position')->nullable();
            $table->timestamps();
        });
    }
};