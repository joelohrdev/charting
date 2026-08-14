<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('activity_logs', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();

            // What happened, as a stable machine-readable key.
            $table->string('action');

            // What it happened to. Nullable, because signing in has no subject.
            $table->nullableMorphs('subject');

            // Context worth keeping even after the subject is hard-deleted:
            // the patient's name and room, the impersonating admin, and so on.
            $table->json('properties')->nullable();

            $table->string('ip_address', 45)->nullable();
            $table->timestamps();

            // The student page reads a single user's feed, newest first.
            $table->index(['user_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('activity_logs');
    }
};
