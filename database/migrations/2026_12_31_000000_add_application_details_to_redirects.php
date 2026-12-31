<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('redirects')) {
            return;
        }

        Schema::table('redirects', function (Blueprint $table): void {
            if (! Schema::hasColumn('redirects', 'application_name')) {
                $table->string('application_name', 150)->nullable();
            }
            if (! Schema::hasColumn('redirects', 'description')) {
                $table->text('description')->nullable();
            }
            if (! Schema::hasColumn('redirects', 'image_path')) {
                $table->string('image_path')->nullable();
            }
        });
    }

    public function down(): void
    {
        // Keep application metadata when rolling back; redirects may predate Laravel.
    }
};
