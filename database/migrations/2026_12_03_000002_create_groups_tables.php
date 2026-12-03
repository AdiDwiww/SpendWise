<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('groups', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('owner_id')->constrained('users')->cascadeOnDelete();
            $table->string('name');
            $table->string('slug')->unique();
            $table->text('description')->nullable();
            $table->string('photo_path')->nullable();
            $table->string('type', 40)->default('split_bill');
            $table->string('financial_mode', 40)->default('hybrid');
            $table->string('duration_type', 30)->default('ongoing');
            $table->string('currency', 10)->default('IDR');
            $table->date('start_date')->nullable();
            $table->date('end_date')->nullable();
            $table->decimal('budget_amount', 15, 2)->nullable();
            $table->string('privacy', 30)->default('invite_only');
            $table->string('invite_code', 32)->unique();
            $table->timestamp('invite_expires_at')->nullable();
            $table->timestamp('archived_at')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['owner_id', 'archived_at']);
            $table->index(['type', 'financial_mode']);
        });

        Schema::create('group_members', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('group_id')->constrained('groups')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('role', 30)->default('member');
            $table->string('status', 30)->default('active');
            $table->timestamp('joined_at')->useCurrent();
            $table->timestamp('left_at')->nullable();
            $table->timestamps();

            $table->unique(['group_id', 'user_id']);
            $table->index(['user_id', 'status']);
            $table->index(['group_id', 'role', 'status']);
        });

        Schema::create('group_settings', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('group_id')->unique()->constrained('groups')->cascadeOnDelete();
            $table->boolean('allow_member_create_expense')->default(true);
            $table->boolean('require_expense_approval')->default(false);
            $table->boolean('allow_member_invite')->default(false);
            $table->boolean('enable_split_bill')->default(true);
            $table->boolean('enable_reimbursement')->default(false);
            $table->boolean('enable_cash_management')->default(false);
            $table->boolean('allow_negative_cash')->default(false);
            $table->string('default_split_method', 30)->default('equal');
            $table->json('allowed_funding_sources')->nullable();
            $table->timestamps();
        });

        Schema::create('group_invitations', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('group_id')->constrained('groups')->cascadeOnDelete();
            $table->foreignId('invited_by')->constrained('users')->cascadeOnDelete();
            $table->string('email')->nullable();
            $table->string('token', 64)->unique();
            $table->string('role', 30)->default('member');
            $table->string('status', 30)->default('pending');
            $table->timestamp('expires_at')->nullable();
            $table->foreignId('accepted_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('accepted_at')->nullable();
            $table->timestamps();

            $table->index(['group_id', 'status']);
            $table->index(['email', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('group_invitations');
        Schema::dropIfExists('group_settings');
        Schema::dropIfExists('group_members');
        Schema::dropIfExists('groups');
    }
};
