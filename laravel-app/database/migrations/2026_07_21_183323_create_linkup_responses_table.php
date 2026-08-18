<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('linkup_responses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('linkup_request_id')->constrained('linkup_requests')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->enum('response', ['interested', 'skip'])->default('interested');
            $table->text('message')->nullable();
            $table->timestamps();
            $table->unique(['linkup_request_id', 'user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('linkup_responses');
    }
};
