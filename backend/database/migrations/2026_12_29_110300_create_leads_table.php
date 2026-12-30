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
        Schema::create('leads', function (Blueprint $table) {
            $table->id();
            $table->foreignId('workspace_id')->constrained()->cascadeOnDelete();
            $table->foreignId('assigned_agent_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('name', 120);
            $table->string('email');
            $table->string('company', 160);
            $table->string('job_title', 120)->nullable();
            $table->unsignedInteger('company_size')->nullable();
            $table->string('source', 40);
            $table->string('status', 20);
            $table->unsignedTinyInteger('score')->default(0);
            $table->string('sentiment', 20);
            $table->string('intent', 30);
            $table->json('score_factors_json')->nullable();
            $table->unsignedBigInteger('deal_value_cents')->default(0);
            $table->text('message')->nullable();
            $table->text('notes')->nullable();
            $table->timestamp('last_activity_at')->nullable();
            $table->timestamps();

            $table->unique(['workspace_id', 'email']);
            $table->index(['workspace_id', 'score']);
            $table->index(['workspace_id', 'status']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('leads');
    }
};
