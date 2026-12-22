<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('packages', function (Blueprint $table) {
            $table->id();
            $table->string('slug')->unique();
            $table->string('name');
            $table->string('level');
            $table->unsignedBigInteger('price');
            $table->string('days');
            $table->string('people');
            $table->unsignedTinyInteger('min_pax');
            $table->unsignedTinyInteger('max_pax');
            $table->unsignedTinyInteger('deposit');
            $table->json('includes');
            $table->string('image');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('packages');
    }
};
