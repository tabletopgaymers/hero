<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Spatie\Permission\Exceptions\RoleDoesNotExist;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
	use RefreshDatabase;

	protected function setUp(): void
	{
		parent::setUp();

		config([
			'services.turnstile.site_key' => 'synthetic-site-key',
			'services.turnstile.secret_key' => 'synthetic-secret-key',
		]);
		Http::preventStrayRequests()->fake([
			'https://challenges.cloudflare.com/turnstile/v0/siteverify' => Http::response(['success' => true, 'action' => 'register']),
		]);
	}

	public function test_registration_screen_can_be_rendered(): void
	{
		$response = $this->get('/register');

		$response->assertStatus(200);
	}

	public function test_new_users_can_register(): void
	{
		Notification::fake();

		Role::query()->create(['name' => 'hero', 'guard_name' => 'web']);
		$testTransactionLevel = DB::transactionLevel();
		Event::listen(Registered::class, function (Registered $event) use ($testTransactionLevel): void {
			$this->assertSame($testTransactionLevel, DB::transactionLevel());
			$this->assertTrue($event->user->hasRole('hero', 'web'));
		});

		$response = $this->post('/register', [
			'email' => 'registration@example.test',
			'password' => 'password',
			'password_confirmation' => 'password',
			'cf-turnstile-response' => 'synthetic-registration-token',
		]);

		$response->assertRedirect(route('quests.index', absolute: FALSE));
		$user = User::query()->sole();
		$this->assertAuthenticatedAs($user);
		$this->assertNull($user->email_verified_at);
		$this->assertTrue($user->hasRole('hero', 'web'));
		Notification::assertSentToTimes($user, VerifyEmail::class, 1);

		$verification = Notification::sent($user, VerifyEmail::class)->sole();
		Auth::logout();
		$loginSessionKey = Auth::guard()->getName();

		$this->get($verification->toMail($user)->actionUrl)
			->assertRedirect(route('email.verified'))
			->assertSessionMissing($loginSessionKey);

		$this->assertTrue($user->fresh()->hasVerifiedEmail());
		$this->assertGuest();
		$this->get(route('email.verified'))
			->assertSee(route('sign-in'))
			->assertSee('Sign In');
	}

	public function test_registration_rolls_back_when_the_default_role_is_missing(): void
	{
		Event::fake([Registered::class]);
		Notification::fake();
		$this->withoutExceptionHandling();

		try
		{
			$this->post('/register', [
				'email' => 'registration-rollback@example.test',
				'password' => 'password',
				'password_confirmation' => 'password',
				'cf-turnstile-response' => 'synthetic-registration-token',
			]);

			$this->fail('Expected registration to fail without the default role.');
		}
		catch (RoleDoesNotExist)
		{
			$this->assertDatabaseMissing('users', ['email' => 'registration-rollback@example.test']);
			$this->assertGuest();
			Event::assertNotDispatched(Registered::class);
			Notification::assertNothingSent();
		}
	}
}
