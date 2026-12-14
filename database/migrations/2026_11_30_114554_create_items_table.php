<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('category_id')->constrained()->restrictOnDelete();
            $table->foreignId('location_id')->constrained()->restrictOnDelete();
            $table->string('ticket_code', 16)->nullable()->unique();
            $table->string('type', 10)->index();
            $table->string('title', 120);
            $table->string('specific_location', 120);
            $table->date('incident_date');
            $table->text('description');
            $table->string('photo_path')->nullable();
            $table->string('verification_question', 200)->nullable();
            $table->string('status', 20)->default('open')->index();
            $table->boolean('is_taken_down')->default(false)->index();
            $table->string('takedown_reason', 500)->nullable();
            $table->timestamp('resolved_at')->nullable();
            $table->timestamps();

            $table->index(['type', 'status']);
            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('items');
    }
};
