<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use PDO;
use Tests\TestCase;

class CreateAdminUserCommandTest extends TestCase
{
    private const TEST_CONNECTION = 'create_admin_command_test';

    private bool $testConnectionConfigured = false;

    private ?string $originalConfiguredDefault = null;

    private ?string $originalManagerDefault = null;

    protected function setUp(): void
    {
        parent::setUp();

        if (! in_array('sqlite', PDO::getAvailableDrivers(), true)) {
            $this->markTestSkipped('PDO SQLite driver is required for isolated admin command tests.');
        }

        $this->originalConfiguredDefault = config('database.default');
        $this->originalManagerDefault = DB::getDefaultConnection();

        Config::set('database.connections.'.self::TEST_CONNECTION, [
            'driver' => 'sqlite',
            'database' => ':memory:',
            'prefix' => '',
            'foreign_key_constraints' => true,
        ]);

        DB::purge(self::TEST_CONNECTION);
        Config::set('database.default', self::TEST_CONNECTION);
        DB::setDefaultConnection(self::TEST_CONNECTION);
        $this->testConnectionConfigured = true;

        Schema::connection(self::TEST_CONNECTION)->create('users', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->string('email')->unique();
            $table->timestamp('email_verified_at')->nullable();
            $table->string('password');
            $table->string('role', 32);
            $table->boolean('is_active')->default(true);
            $table->rememberToken();
            $table->timestamps();
        });
    }

    public function test_interactive_command_creates_active_admin_with_hashed_password_and_no_password_output(): void
    {
        $password = 'admin-command-test-password';

        $this->artisan('app:create-admin')
            ->expectsQuestion('Nama Admin', '  Admin Uji  ')
            ->expectsQuestion('Email Admin', '  ADMIN-UJI@example.test  ')
            ->expectsQuestion('Password Admin', $password)
            ->expectsQuestion('Konfirmasi password', $password)
            ->doesntExpectOutputToContain($password)
            ->assertExitCode(Command::SUCCESS);

        $user = User::query()->where('email', 'admin-uji@example.test')->firstOrFail();

        $this->assertSame('Admin Uji', $user->name);
        $this->assertSame('admin', $user->role);
        $this->assertSame('Admin Kepegawaian', config('roles.internal.'.$user->role));
        $this->assertTrue($user->is_active);
        $this->assertNotSame($password, $user->password);
        $this->assertTrue(Hash::check($password, $user->password));
    }

    public function test_duplicate_email_is_rejected_without_changing_existing_user(): void
    {
        $existingUser = new User;
        $existingUser->name = 'Existing User';
        $existingUser->email = 'existing@example.test';
        $existingUser->password = 'existing-test-password';
        $existingUser->role = 'student';
        $existingUser->is_active = false;
        $existingUser->save();
        $originalPasswordHash = $existingUser->password;

        $this->artisan('app:create-admin')
            ->expectsQuestion('Nama Admin', 'Admin Baru')
            ->expectsQuestion('Email Admin', ' EXISTING@example.test ')
            ->expectsOutputToContain('Email Admin sudah terdaftar.')
            ->doesntExpectOutputToContain('Password Admin')
            ->assertExitCode(Command::FAILURE);

        $existingUser->refresh();

        $this->assertSame('Existing User', $existingUser->name);
        $this->assertSame('existing@example.test', $existingUser->email);
        $this->assertSame($originalPasswordHash, $existingUser->password);
        $this->assertSame('student', $existingUser->role);
        $this->assertFalse($existingUser->is_active);
        $this->assertDatabaseCount('users', 1);
    }

    public function test_empty_name_is_rejected(): void
    {
        $this->artisan('app:create-admin')
            ->expectsQuestion('Nama Admin', '   ')
            ->expectsOutputToContain('Nama Admin wajib diisi.')
            ->assertExitCode(Command::FAILURE);

        $this->assertDatabaseCount('users', 0);
    }

    public function test_invalid_email_is_rejected(): void
    {
        $this->artisan('app:create-admin')
            ->expectsQuestion('Nama Admin', 'Admin Uji')
            ->expectsQuestion('Email Admin', 'bukan-email')
            ->expectsOutputToContain('Format Email Admin tidak valid.')
            ->assertExitCode(Command::FAILURE);

        $this->assertDatabaseCount('users', 0);
    }

    public function test_password_shorter_than_twelve_characters_is_rejected(): void
    {
        $this->artisan('app:create-admin')
            ->expectsQuestion('Nama Admin', 'Admin Uji')
            ->expectsQuestion('Email Admin', 'admin-uji@example.test')
            ->expectsQuestion('Password Admin', 'short-pass')
            ->expectsOutputToContain('Password Admin minimal 12 karakter.')
            ->doesntExpectOutputToContain('short-pass')
            ->assertExitCode(Command::FAILURE);

        $this->assertDatabaseCount('users', 0);
    }

    public function test_mismatched_password_confirmation_is_rejected(): void
    {
        $this->artisan('app:create-admin')
            ->expectsQuestion('Nama Admin', 'Admin Uji')
            ->expectsQuestion('Email Admin', 'admin-uji@example.test')
            ->expectsQuestion('Password Admin', 'admin-command-test-password')
            ->expectsQuestion('Konfirmasi password', 'different-test-password')
            ->expectsOutputToContain('Konfirmasi password tidak cocok.')
            ->doesntExpectOutputToContain('admin-command-test-password')
            ->assertExitCode(Command::FAILURE);

        $this->assertDatabaseCount('users', 0);
    }

    public function test_non_interactive_execution_is_rejected_without_creating_a_user(): void
    {
        $this->artisan('app:create-admin', ['--no-interaction' => true])
            ->expectsOutputToContain('hanya dapat dijalankan secara interaktif')
            ->assertExitCode(Command::FAILURE);

        $this->assertDatabaseCount('users', 0);
    }

    protected function tearDown(): void
    {
        if ($this->testConnectionConfigured) {
            try {
                Schema::connection(self::TEST_CONNECTION)->dropIfExists('users');
            } finally {
                try {
                    DB::disconnect(self::TEST_CONNECTION);
                    DB::purge(self::TEST_CONNECTION);
                } finally {
                    Config::set('database.connections.'.self::TEST_CONNECTION, null);
                    Config::set('database.default', $this->originalConfiguredDefault);
                    DB::setDefaultConnection($this->originalManagerDefault);
                }
            }
        }

        parent::tearDown();
    }
}
