<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class RedirectManagerTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_sees_public_shortcut_directory(): void
    {
        $userId = $this->createUser();
        DB::table('redirects')->insert([
            'slug' => 'helpdesk',
            'url' => 'https://support.example.com/',
            'created_by' => $userId,
        ]);

        $this->get('/')
            ->assertOk()
            ->assertSee('Where to?')
            ->assertSee('/helpdesk');
    }

    public function test_existing_password_hash_can_authenticate_in_laravel(): void
    {
        $this->createUser('admin@example.com', 'legacy-password');

        $this->post('/login', [
            'email' => 'ADMIN@example.com',
            'password' => 'legacy-password',
        ])->assertRedirect('/dashboard')
            ->assertSessionHas('session_version', 1);
    }

    public function test_first_login_prompts_admin_to_change_password(): void
    {
        $userId = $this->createUser();
        DB::table('users')->where('id', $userId)->update(['must_change_password' => 1]);

        $this->post('/login', [
            'email' => 'admin@example.com',
            'password' => 'legacy-password',
        ])->assertRedirect('/account?must=1');
    }

    public function test_shortlink_redirect_tracks_click_without_setting_session_cookie(): void
    {
        $userId = $this->createUser();
        DB::table('redirects')->insert([
            'slug' => 'helpdesk',
            'url' => 'https://support.example.com/',
            'created_by' => $userId,
        ]);

        $response = $this->get('/helpdesk');
        $response->assertRedirect('https://support.example.com/')
            ->assertHeaderMissing('Set-Cookie');
        $this->assertStringContainsString('no-store', $response->headers->get('Cache-Control'));

        $this->assertSame(1, (int) DB::table('redirects')->where('slug', 'helpdesk')->value('clicks'));
    }

    public function test_admin_can_create_redirect_and_reserved_slugs_are_rejected(): void
    {
        $admin = User::query()->create([
            'name' => 'Admin',
            'email' => 'admin@example.com',
            'password_hash' => Hash::make('legacy-password'),
            'is_active' => 1,
            'must_change_password' => 0,
            'session_version' => 1,
        ]);

        $this->actingAs($admin)->withSession(['session_version' => 1])
            ->post('/redirects/create', [
                'application_name' => 'Employee Portal',
                'description' => 'Internal employee services.',
                'slug' => 'New-Link',
                'url' => 'https://example.com/',
                'is_active' => '1',
            ])->assertRedirect('/dashboard');

        $this->assertDatabaseHas('redirects', [
            'slug' => 'new-link',
            'url' => 'https://example.com/',
            'application_name' => 'Employee Portal',
            'description' => 'Internal employee services.',
            'is_active' => 1,
            'created_by' => $admin->id,
        ]);
        $createdId = (int) DB::table('redirects')->where('slug', 'new-link')->value('id');
        $this->actingAs($admin)->withSession(['session_version' => 1])
            ->get('/dashboard')
            ->assertOk()
            ->assertSee('Employee Portal')
            ->assertSee('Admin')
            ->assertSee('Created by')
            ->assertSee('copy-feedback', false)
            ->assertSee('row-actions', false)
            ->assertDontSee('Clicks')
            ->assertSee('/redirects/'.$createdId.'/edit');

        $this->actingAs($admin)->withSession(['session_version' => 1])
            ->post('/redirects/create', [
                'application_name' => 'Reserved',
                'slug' => 'login',
                'url' => 'https://example.com/',
            ])->assertSessionHasErrors('slug');
    }

    public function test_admin_can_create_disabled_redirect_with_an_uploaded_icon(): void
    {
        Storage::fake('public');
        $admin = User::query()->create([
            'name' => 'Admin',
            'email' => 'admin@example.com',
            'password_hash' => Hash::make('legacy-password'),
            'is_active' => 1,
            'must_change_password' => 0,
            'session_version' => 1,
        ]);

        $this->actingAs($admin)->withSession(['session_version' => 1])
            ->post('/redirects/create', [
                'application_name' => 'Reports',
                'description' => 'Reporting dashboard',
                'slug' => 'reports',
                'url' => 'https://reports.example.com/',
                'is_active' => '0',
                'image' => UploadedFile::fake()->image('reports.png'),
            ])->assertRedirect('/dashboard');

        $redirect = DB::table('redirects')->where('slug', 'reports')->first();
        $this->assertNotNull($redirect);
        $this->assertSame(0, (int) $redirect->is_active);
        $this->assertSame('Admin', DB::table('users')->where('id', $redirect->created_by)->value('name'));
        $this->assertNotEmpty($redirect->created_at);
        $this->assertNotEmpty($redirect->image_path);
        Storage::disk('public')->assertExists($redirect->image_path);
    }

    public function test_admin_can_edit_redirect_on_a_dedicated_page(): void
    {
        $adminId = $this->createUser();
        $redirectId = (int) DB::table('redirects')->insertGetId([
            'slug' => 'old-portal',
            'url' => 'https://old.example.com/',
            'application_name' => 'Old Portal',
            'description' => 'Old description',
            'created_by' => $adminId,
        ]);
        $createdAt = DB::table('redirects')->where('id', $redirectId)->value('created_at');
        $admin = User::query()->findOrFail($adminId);

        $this->actingAs($admin)->withSession(['session_version' => 1])
            ->get('/redirects/'.$redirectId.'/edit')
            ->assertOk()
            ->assertSee('Edit redirect')
            ->assertSee('Old Portal')
            ->assertSee('Save changes');

        $this->actingAs($admin)->withSession(['session_version' => 1])
            ->post('/redirects/'.$redirectId.'/edit', [
                'application_name' => 'Updated Portal',
                'description' => 'Updated description',
                'slug' => 'new-portal',
                'url' => 'https://new.example.com/',
                'is_active' => '1',
            ])->assertRedirect('/dashboard');

        $this->assertDatabaseHas('redirects', [
            'id' => $redirectId,
            'application_name' => 'Updated Portal',
            'description' => 'Updated description',
            'slug' => 'new-portal',
            'url' => 'https://new.example.com/',
            'is_active' => 1,
            'created_by' => $adminId,
            'created_at' => $createdAt,
        ]);
    }

    private function createUser(string $email = 'admin@example.com', string $password = 'legacy-password'): int
    {
        return (int) DB::table('users')->insertGetId([
            'name' => 'Admin',
            'email' => $email,
            'password_hash' => Hash::make($password),
            'is_active' => 1,
            'must_change_password' => 0,
            'session_version' => 1,
        ]);
    }
}
