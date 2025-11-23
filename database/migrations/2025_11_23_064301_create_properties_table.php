<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('properties', function (Blueprint $table) {
            $table->id(); // id
            $table->foreignId('owner_id') // FK -> users.id
                ->constrained('users')
                ->onDelete('cascade');

            $table->string('title'); // room title
            $table->text('description')->nullable(); // room details
            $table->decimal('price', 10, 2); // price
            $table->string('location'); // simple text
            $table->enum('type', ['single', 'shared', 'apartment', 'short_stay']); // room category
            $table->enum('stay_type', ['monthly', 'daily']); // student or traveler
            $table->boolean('availability')->default(true); // available or not

            $table->timestamps(); // created_at, updated_at
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('properties');
    }
};
