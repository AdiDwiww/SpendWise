<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('categories', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('group_id')->nullable()->constrained('groups')->cascadeOnDelete();
            $table->string('name');
            $table->string('slug');
            $table->string('type', 20)->default('expense');
            $table->string('icon', 50)->default('receipt');
            $table->string('color', 20)->default('#111214');
            $table->boolean('is_system')->default(false);
            $table->timestamps();

            $table->unique(['group_id', 'slug']);
            $table->index(['type', 'is_system']);
        });

        Schema::create('cash_accounts', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('group_id')->constrained('groups')->cascadeOnDelete();
            $table->string('name');
            $table->string('account_type', 30)->default('cash');
            $table->decimal('opening_balance', 15, 2)->default(0);
            $table->decimal('current_balance', 15, 2)->default(0);
            $table->boolean('is_default')->default(false);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['group_id', 'is_active']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cash_accounts');
        Schema::dropIfExists('categories');
    }
};
