<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\AdminUserSeeder;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Hash;
use RuntimeException;
use Tests\TestCase;

class AdminUserSeederTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::create('users', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->string('email')->unique();
            $table->string('phone')->nullable();
            $table->string('password');
            $table->string('role');
            $table->timestamps();
        });
    }

    protected function tearDown(): void
    {
        Schema::dropIfExists('users');
        parent::tearDown();
    }

    public function test_it_seeds_only_the_admin_with_the_configured_password(): void
    {
        config(['services.admin_seed.password' => 'a-strong-test-password']);

        $this->seed(AdminUserSeeder::class);

        $admin = User::query()->where('email', 'admin@example.com')->firstOrFail();

        $this->assertSame('admin', $admin->role);
        $this->assertTrue(Hash::check('a-strong-test-password', $admin->password));
        $this->assertDatabaseCount('users', 1);

        config(['services.admin_seed.password' => 'a-new-test-password']);
        $this->seed(AdminUserSeeder::class);

        $admin->refresh();
        $this->assertTrue(Hash::check('a-new-test-password', $admin->password));
        $this->assertDatabaseCount('users', 1);
    }

    public function test_it_requires_a_configured_password(): void
    {
        config(['services.admin_seed.password' => null]);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('ADMIN_SEED_PASSWORD must be set');

        $this->seed(AdminUserSeeder::class);
    }
}
