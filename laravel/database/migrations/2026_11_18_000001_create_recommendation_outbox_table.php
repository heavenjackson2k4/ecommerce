<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('recommendation_outbox', function (Blueprint $table) {
            $table->id();
            $table->uuid('event_id')->unique();
            $table->string('type', 100)->index();
            $table->unsignedSmallInteger('version')->default(1);
            $table->unsignedBigInteger('user_id')->nullable()->index();
            $table->string('session_id', 128)->nullable()->index();
            $table->uuid('anonymous_id')->nullable()->index();
            $table->json('payload');
            $table->timestamp('occurred_at');
            $table->timestamp('queued_at')->nullable()->index();
            $table->timestamp('published_at')->nullable()->index();
            $table->timestamps();

            $table->index(['published_at', 'id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('recommendation_outbox');
    }
};
