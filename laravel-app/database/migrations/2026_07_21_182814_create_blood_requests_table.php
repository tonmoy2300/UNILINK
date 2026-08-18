<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('blood_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('requester_id')->constrained('users')->cascadeOnDelete();
            $table->string('blood_group', 5);
            $table->text('reason')->nullable();
            $table->enum('urgency', ['Normal', 'High', 'Critical'])->default('Normal');
            $table->enum('status', ['open', 'fulfilled', 'closed'])->default('open');
            $table->foreignId('fulfilled_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['status', 'blood_group']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('blood_requests');
    }
};
