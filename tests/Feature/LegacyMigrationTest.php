<?php

namespace Tests\Feature;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class LegacyMigrationTest extends TestCase
{
    public function test_initial_migration_keeps_existing_sqlite_tables_and_records(): void
    {
        config([
            'database.connections.legacy_fixture' => [
                'driver' => 'sqlite',
                'database' => ':memory:',
                'prefix' => '',
                'foreign_key_constraints' => true,
            ],
            'database.default' => 'legacy_fixture',
        ]);
        DB::purge('legacy_fixture');

        Schema::create('users', function (Blueprint $table): void {
            $table->increments('id');
            $table->string('name');
            $table->string('email')->unique();
            $table->string('password_hash');
            $table->boolean('is_active')->default(true);
            $table->boolean('must_change_password')->default(true);
            $table->integer('session_version')->default(1);
            $table->timestamp('last_login_at')->nullable();
            $table->timestamp('created_at')->useCurrent();
            $table->timestamp('deleted_at')->nullable();
        });
        Schema::create('redirects', function (Blueprint $table): void {
            $table->increments('id');
            $table->string('slug')->unique();
            $table->text('url');
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('clicks')->default(0);
            $table->timestamp('last_clicked_at')->nullable();
            $table->unsignedInteger('created_by');
            $table->unsignedInteger('updated_by')->nullable();
            $table->timestamp('created_at')->useCurrent();
            $table->timestamp('updated_at')->nullable();
            $table->timestamp('deleted_at')->nullable();
        });
        Schema::create('login_attempts', function (Blueprint $table): void {
            $table->increments('id');
            $table->string('email');
            $table->string('ip');
            $table->bigInteger('attempted_at');
        });
        DB::table('users')->insert([
            'id' => 11,
            'name' => 'Original admin',
            'email' => 'original@example.com',
            'password_hash' => 'keep-this-hash',
        ]);
        DB::table('redirects')->insert([
            'id' => 22,
            'slug' => 'original-link',
            'url' => 'https://example.com/',
            'created_by' => 11,
        ]);

        $migration = require database_path('migrations/2026_12_30_000000_create_redirect_manager_tables.php');
        $migration->up();

        $this->assertSame('keep-this-hash', DB::table('users')->where('id', 11)->value('password_hash'));
        $this->assertSame('https://example.com/', DB::table('redirects')->where('id', 22)->value('url'));
        $this->assertSame(1, DB::table('users')->count());
        $this->assertSame(1, DB::table('redirects')->count());

        DB::purge('legacy_fixture');
        config(['database.default' => 'sqlite']);
    }
}
