<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('users')) {
            Schema::create('users', function (Blueprint $table): void {
                $table->id();
                $table->string('name');
                $table->string('email')->collation('NOCASE')->unique();
                $table->string('password_hash');
                $table->boolean('is_active')->default(true);
                $table->boolean('must_change_password')->default(true);
                $table->integer('session_version')->default(1);
                $table->timestamp('last_login_at')->nullable();
                $table->timestamp('created_at')->useCurrent();
                $table->timestamp('deleted_at')->nullable();
            });
        }

        if (! Schema::hasTable('redirects')) {
            Schema::create('redirects', function (Blueprint $table): void {
                $table->id();
                $table->string('slug')->collation('NOCASE')->unique();
                $table->text('url');
                $table->boolean('is_active')->default(true);
                $table->unsignedInteger('clicks')->default(0);
                $table->timestamp('last_clicked_at')->nullable();
                $table->foreignId('created_by')->constrained('users');
                $table->foreignId('updated_by')->nullable()->constrained('users');
                $table->timestamp('created_at')->useCurrent();
                $table->timestamp('updated_at')->nullable();
                $table->timestamp('deleted_at')->nullable();
            });
        }

        if (! Schema::hasTable('login_attempts')) {
            Schema::create('login_attempts', function (Blueprint $table): void {
                $table->id();
                $table->string('email');
                $table->string('ip');
                $table->bigInteger('attempted_at');
            });
        }
    }

    public function down(): void
    {
        // The tables may predate Laravel; rollback must never erase their data.
    }
};
