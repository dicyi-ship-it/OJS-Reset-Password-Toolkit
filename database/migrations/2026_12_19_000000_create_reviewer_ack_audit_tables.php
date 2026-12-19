<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $this->requireLaravelDatabase();

        if (! Schema::hasTable('users')) {
            Schema::create('users', function (Blueprint $table) {
                $table->id();
                $table->string('name');
                $table->string('email')->unique();
                $table->timestamp('email_verified_at')->nullable();
                $table->string('password');
                $table->rememberToken();
                $table->timestamps();
            });
        }

        Schema::create('ojs_reviewer_ack_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('admin_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->unsignedBigInteger('ojs_operator_id');
            $table->string('operator');
            $table->unsignedBigInteger('journal_id')->index();
            $table->unsignedBigInteger('review_id')->index();
            $table->unsignedBigInteger('submission_id')->index();
            $table->unsignedBigInteger('reviewer_id')->index();
            $table->string('reviewer_name');
            $table->string('reviewer_email');
            $table->text('submission_title');
            $table->text('journal_name')->nullable();
            $table->text('custom_note')->nullable();
            $table->string('mail_from');
            $table->string('status')->index();
            $table->text('error_message')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->timestamp('sent_at')->nullable();
            $table->timestamp('synced_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        $this->requireLaravelDatabase();
        Schema::dropIfExists('ojs_reviewer_ack_logs');
    }

    private function requireLaravelDatabase(): void
    {
        if (DB::getDefaultConnection() === 'ojs_db') {
            throw new RuntimeException('Run this migration on the Laravel audit database.');
        }
    }
};
