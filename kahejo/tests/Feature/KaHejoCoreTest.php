<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\CarbonFootprint;
use App\Models\Reward;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class KaHejoCoreTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_pages_are_accessible(): void
    {
        $this->get('/')->assertStatus(200);
        $this->get('/login')->assertStatus(200);
        $this->get('/register')->assertStatus(200);
        $this->get('/faqs')->assertStatus(200);
        $this->get('/admin/login')->assertStatus(200);
    }

    public function test_protected_user_routes_redirect_when_unauthenticated(): void
    {
        $this->get('/main')->assertRedirect('/login');
        $this->get('/carbon')->assertRedirect('/login');
        $this->get('/profile')->assertRedirect('/login');
    }

    public function test_admin_routes_require_admin_authentication(): void
    {
        $this->get('/admin/dashboard')->assertStatus(302);
        $this->get('/admin/users')->assertStatus(302);
        $this->get('/admin/faqs')->assertStatus(302);
    }

    public function test_authenticated_user_can_access_dashboard(): void
    {
        $user = User::create([
            'name' => 'Test User',
            'email' => 'test@kahejo.test',
            'password' => bcrypt('password'),
        ]);

        $this->actingAs($user)
            ->get('/main')
            ->assertStatus(200);
    }

    public function test_authenticated_admin_can_access_all_admin_views(): void
    {
        $admin = Admin::create([
            'name' => 'Super Admin',
            'email' => 'admin@kahejo.test',
            'password' => bcrypt('password'),
        ]);

        $this->actingAs($admin, 'admin')->get('/admin/dashboard')->assertStatus(200);
        $this->actingAs($admin, 'admin')->get('/admin/users')->assertStatus(200);
        $this->actingAs($admin, 'admin')->get('/admin/rewards')->assertStatus(200);
        $this->actingAs($admin, 'admin')->get('/admin/rewards/create')->assertStatus(200);
        $this->actingAs($admin, 'admin')->get('/admin/achievements')->assertStatus(200);
        $this->actingAs($admin, 'admin')->get('/admin/achievements/create')->assertStatus(200);
        $this->actingAs($admin, 'admin')->get('/admin/history-claims')->assertStatus(200);
        $this->actingAs($admin, 'admin')->get('/admin/user-achievements')->assertStatus(200);
    }

    public function test_reward_redeem_deducts_user_points_and_stock(): void
    {
        $user = User::create([
            'name' => 'Eco User',
            'email' => 'eco@kahejo.test',
            'password' => bcrypt('password'),
            'points' => 150,
        ]);

        $reward = Reward::create([
            'reward_name' => 'Tumbler Ramah Lingkungan',
            'reward_description' => 'Tumbler stainless',
            'points_required' => 100,
            'stock' => 2,
            'reward_image' => 'images/tumbler.png',
        ]);

        // Redeem pertama berhasil (150 -> 50 poin, stok 2 -> 1)
        $this->actingAs($user)
            ->post("/rewards/{$reward->id}/redeem")
            ->assertSessionHas('success');

        $this->assertEquals(50, $user->fresh()->points);
        $this->assertEquals(1, $reward->fresh()->stock);

        // Redeem kedua ditolak karena sisa poin 50 < 100
        $this->actingAs($user->fresh())
            ->post("/rewards/{$reward->id}/redeem")
            ->assertSessionHas('error');

        $this->assertEquals(50, $user->fresh()->points);
        $this->assertEquals(1, $reward->fresh()->stock);
    }

    public function test_user_cannot_view_another_users_carbon_footprint(): void
    {
        $owner = User::create([
            'name' => 'Owner User',
            'email' => 'owner@kahejo.test',
            'password' => bcrypt('password'),
        ]);

        $intruder = User::create([
            'name' => 'Intruder User',
            'email' => 'intruder@kahejo.test',
            'password' => bcrypt('password'),
        ]);

        $record = CarbonFootprint::create([
            'user_id' => $owner->id,
            'month' => '2026-12-01',
            'electricity' => 50,
            'transportation' => 20,
            'waste' => 10,
            'water' => 5,
            'total' => 85,
        ]);

        $this->actingAs($intruder)
            ->get("/carbon/{$record->id}")
            ->assertRedirect(route('carbon'));
    }

    public function test_admin_reward_upload_uses_storage_disk(): void
    {
        Storage::fake('public');

        $admin = Admin::create([
            'name' => 'Upload Admin',
            'email' => 'upload@kahejo.test',
            'password' => bcrypt('password'),
        ]);

        $file = UploadedFile::fake()->create('bottle.jpg', 100, 'image/jpeg');

        $this->actingAs($admin, 'admin')
            ->post('/admin/rewards', [
                'reward_name' => 'Botol Kaca',
                'reward_description' => 'Botol ramah lingkungan',
                'points_required' => 80,
                'stock' => 10,
                'reward_image' => $file,
            ])
            ->assertRedirect(route('admin.rewards.index'));

        $reward = Reward::where('reward_name', 'Botol Kaca')->firstOrFail();
        $this->assertStringStartsWith('storage/rewards/', $reward->reward_image);
    }
}
