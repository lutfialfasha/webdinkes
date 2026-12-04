<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use PDO;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    private const TEST_CONNECTION = 'authentication_test';

    private const TEST_PASSWORD = 'correct-test-password';

    private bool $testConnectionConfigured = false;

    private ?string $originalConfiguredDefault = null;

    private ?string $originalManagerDefault = null;

    protected function setUp(): void
    {
        parent::setUp();

        if (! in_array('sqlite', PDO::getAvailableDrivers(), true)) {
            $this->markTestSkipped('PDO SQLite driver is required for isolated authentication feature tests.');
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

        Schema::connection(self::TEST_CONNECTION)->create('intern_applications', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('applicant_id')->nullable();
            $table->string('applicant_name', 255);
            $table->string('applicant_email', 255)->nullable();
            $table->string('applicant_phone', 32)->nullable();
            $table->string('status', 32);
            $table->dateTime('submitted_at');
            $table->unsignedBigInteger('decided_by_id')->nullable();
            $table->dateTime('decided_at')->nullable();
            $table->text('decision_note')->nullable();
            $table->timestamps();
        });

        Schema::connection(self::TEST_CONNECTION)->create('internships', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('intern_application_id')->constrained(table: 'intern_applications')->restrictOnDelete();
            $table->foreignId('student_id')->constrained(table: 'users')->restrictOnDelete();
            $table->foreignId('primary_supervisor_id')->nullable()->constrained(table: 'users')->restrictOnDelete();
            $table->date('start_date');
            $table->date('end_date');
            $table->string('unit_name')->nullable();
            $table->string('field_supervisor_name')->nullable();
            $table->string('status', 32);
            $table->timestamps();
            $table->index(['student_id', 'status'], 'internships_student_status_index');
        });
    }

    public function test_login_page_displays_internal_account_form(): void
    {
        $this->get(route('login'))
            ->assertOk()
            ->assertSee('Email')
            ->assertSee('Password');
    }

    public function test_active_user_can_login_with_valid_credentials(): void
    {
        $role = array_key_first(config('roles.internal'));
        $user = $this->createUser('active@example.test', $role);

        $this->post(route('login.store'), [
            'email' => $user->email,
            'password' => self::TEST_PASSWORD,
        ])->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($user, 'web');
    }

    public function test_login_regenerates_the_session_id(): void
    {
        $user = $this->createUser('session@example.test', array_key_first(config('roles.internal')));
        $this->withSession(['pre_login_marker' => 'present']);
        $originalSessionId = session()->getId();

        $this->post(route('login.store'), [
            'email' => $user->email,
            'password' => self::TEST_PASSWORD,
        ])->assertRedirect(route('dashboard'));

        $this->assertNotSame($originalSessionId, session()->getId());
    }

    public function test_wrong_password_is_rejected_with_a_generic_error(): void
    {
        $user = $this->createUser('wrong-password@example.test', array_key_first(config('roles.internal')));

        $this->post(route('login.store'), [
            'email' => $user->email,
            'password' => 'incorrect-test-password',
        ])->assertSessionHasErrors(['email' => 'Email atau password tidak valid.']);

        $this->assertGuest('web');
    }

    public function test_login_rejects_missing_credentials(): void
    {
        $this->post(route('login.store'), [])
            ->assertSessionHasErrors(['email', 'password']);

        $this->assertGuest('web');
    }

    public function test_inactive_user_cannot_login(): void
    {
        $user = $this->createUser('inactive@example.test', array_key_first(config('roles.internal')), false);

        $this->post(route('login.store'), [
            'email' => $user->email,
            'password' => self::TEST_PASSWORD,
        ])->assertSessionHasErrors(['email' => 'Email atau password tidak valid.']);

        $this->assertGuest('web');
    }

    public function test_unknown_role_cannot_login_or_access_the_dashboard(): void
    {
        $user = $this->createUser('unknown-role@example.test', 'unrecognized-role');

        $this->post(route('login.store'), [
            'email' => $user->email,
            'password' => self::TEST_PASSWORD,
        ])->assertSessionHasErrors(['email' => 'Email atau password tidak valid.']);

        $this->assertGuest('web');

        $this->actingAs($user, 'web')
            ->get(route('dashboard'))
            ->assertForbidden();
    }

    public function test_guest_is_redirected_from_the_dashboard_to_login(): void
    {
        $this->get(route('dashboard'))->assertRedirect(route('login'));
    }

    public function test_each_role_can_only_open_its_own_dashboard(): void
    {
        $roles = array_keys(config('roles.internal'));

        foreach ($roles as $role) {
            $user = $this->createUser($role.'@example.test', $role);

            $this->actingAs($user, 'web')
                ->get(route('dashboard.'.$role))
                ->assertOk();

            foreach ($roles as $otherRole) {
                if ($otherRole === $role) {
                    continue;
                }

                $this->get(route('dashboard.'.$otherRole))->assertForbidden();
            }
        }
    }

    public function test_deactivated_user_loses_access_on_the_next_request(): void
    {
        $user = $this->createUser('deactivated@example.test', array_key_first(config('roles.internal')));

        $this->post(route('login.store'), [
            'email' => $user->email,
            'password' => self::TEST_PASSWORD,
        ])->assertRedirect(route('dashboard'));

        $user->is_active = false;
        $user->save();
        Auth::forgetGuards();

        $this->get(route('dashboard'))
            ->assertRedirect(route('login'))
            ->assertSessionHas('status', 'Sesi tidak dapat dilanjutkan. Silakan masuk kembali.');

        $this->assertGuest('web');
    }

    public function test_logout_invalidates_the_session(): void
    {
        $user = $this->createUser('logout@example.test', array_key_first(config('roles.internal')));
        $this->withSession(['private_marker' => 'clear-after-logout']);

        $this->post(route('login.store'), [
            'email' => $user->email,
            'password' => self::TEST_PASSWORD,
        ])->assertRedirect(route('dashboard'));

        $logoutResponse = $this->post(route('logout'))->assertRedirect(route('login'));

        $this->assertGuest('web');
        $logoutResponse->assertSessionMissing('private_marker');
    }

    public function test_logout_regenerates_the_csrf_token(): void
    {
        $user = $this->createUser('csrf-logout@example.test', array_key_first(config('roles.internal')));

        $this->post(route('login.store'), [
            'email' => $user->email,
            'password' => self::TEST_PASSWORD,
        ])->assertRedirect(route('dashboard'));

        $oldToken = session()->token();
        $this->post(route('logout'))->assertRedirect(route('login'));

        $this->assertNotSame($oldToken, session()->token());
    }

    public function test_login_is_rate_limited_by_identity_and_request_source(): void
    {
        $credentials = [
            'email' => 'unknown-rate-limit@example.test',
            'password' => 'incorrect-test-password',
        ];

        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->post(route('login.store'), $credentials)->assertRedirect();
        }

        $this->post(route('login.store'), $credentials)->assertStatus(429);
    }

    public function test_no_separate_candidate_login_or_registration_routes_exist(): void
    {
        $this->assertTrue(Route::has('login'));
        $this->assertFalse(Route::has('candidate.login'));
        $this->assertFalse(Route::has('register'));
        $this->get('/candidate/login')->assertNotFound();
        $this->post('/candidate/login')->assertNotFound();
        $this->get('/register')->assertNotFound();
    }

    protected function tearDown(): void
    {
        if ($this->testConnectionConfigured) {
            try {
                $connection = DB::connection(self::TEST_CONNECTION);

                if ($connection->getDriverName() === 'sqlite' && $connection->getDatabaseName() === ':memory:') {
                    Schema::connection(self::TEST_CONNECTION)->dropIfExists('internships');
                    Schema::connection(self::TEST_CONNECTION)->dropIfExists('intern_applications');
                    Schema::connection(self::TEST_CONNECTION)->dropIfExists('users');
                }
            } finally {
                Auth::forgetGuards();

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

    private function createUser(string $email, string $role, bool $isActive = true): User
    {
        $user = new User;
        $user->name = 'Authentication Test User';
        $user->email = $email;
        $user->password = self::TEST_PASSWORD;
        $user->role = $role;
        $user->is_active = $isActive;
        $user->save();

        return $user;
    }
}
