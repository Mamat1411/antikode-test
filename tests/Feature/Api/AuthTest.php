<?php

use App\Models\PointTransaction;
use App\Models\User;
use Database\Seeders\UserSeeder;

/**
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function registerPayload(array $overrides = []): array
{
    return [
        'name' => 'New Member',
        'email' => 'new@example.com',
        'password' => 'secret-password',
        'password_confirmation' => 'secret-password',
        ...$overrides,
    ];
}

describe('login', function () {
    it('gives a member a token that identifies them', function () {
        $member = User::factory()->create();

        $response = $this->postJson('/api/auth/login', ['email' => $member->email, 'password' => 'password']);

        $response->assertOk()
            ->assertJsonPath('message', 'Login Successful')
            ->assertJsonPath('data.token_type', 'bearer');
        $this->withToken($response->json('data.access_token'))
            ->getJson('/api/auth/me')
            ->assertOk()
            ->assertJsonPath('data.id', $member->id);
    });

    it('works with the seeded member account', function () {
        $this->seed(UserSeeder::class);

        $response = $this->postJson('/api/auth/login', ['email' => 'member@example.com', 'password' => 'password']);

        $response->assertOk();
    });

    it('seeds the bonus for the member account only', function () {
        $this->seed(UserSeeder::class);

        $member = User::query()->where('email', 'member@example.com')->sole();
        $admin = User::query()->where('email', 'admin@example.com')->sole();
        expect($member->points)->toBe(500)
            ->and($admin->points)->toBe(0);
        $this->assertDatabaseCount('point_transactions', 1);
        $this->assertDatabaseHas('point_transactions', ['user_id' => $member->id, 'amount' => 500]);
    });

    it('refuses an admin and a wrong password with the same answer', function (bool $admin, string $password) {
        $user = User::factory()->when($admin, fn ($factory) => $factory->admin())->create();

        $response = $this->postJson('/api/auth/login', ['email' => $user->email, 'password' => $password]);

        $response->assertUnprocessable()->assertJsonPath('errors.email.0', __('auth.failed'));
        $this->assertDatabaseCount('personal_access_tokens', 0);
    })->with([
        'admin with the right password' => [true, 'password'],
        'member with a wrong password' => [false, 'wrong-password'],
    ]);

    it('blocks the sixth attempt within a minute, even with the right password', function () {
        $member = User::factory()->create();
        foreach (range(1, 5) as $attempt) {
            $this->postJson('/api/auth/login', ['email' => $member->email, 'password' => 'wrong-password'])
                ->assertUnprocessable();
        }

        $response = $this->postJson('/api/auth/login', ['email' => $member->email, 'password' => 'password']);

        $response->assertTooManyRequests()->assertJsonPath('status', 429);
    });

    it('requires an email and a password', function () {
        $response = $this->postJson('/api/auth/login');

        $response->assertUnprocessable()->assertOnlyJsonValidationErrors(['email', 'password']);
    });
});

describe('register', function () {
    it('creates a member and returns it without the password', function () {
        $response = $this->postJson('/api/auth/register', registerPayload(['role' => 'admin']));

        $user = User::query()->where('email', 'new@example.com')->sole();
        $response->assertCreated()->assertExactJson([
            'status' => 201,
            'message' => 'Registration Successful',
            'data' => ['id' => $user->id, 'name' => 'New Member', 'email' => 'new@example.com', 'points' => 500],
        ]);
        expect($user->role)->toBe('user')
            ->and($user->email_verified_at)->not->toBeNull();
        $this->postJson('/api/auth/login', ['email' => 'new@example.com', 'password' => 'secret-password'])->assertOk();
    });

    it('records the registration bonus in the point history', function () {
        $this->postJson('/api/auth/register', registerPayload())->assertCreated();

        $user = User::query()->where('email', 'new@example.com')->sole();
        expect($user->points)->toBe(500);
        $this->assertDatabaseCount('point_transactions', 1);
        $this->assertDatabaseHas('point_transactions', ['user_id' => $user->id, 'amount' => 500, 'voucher_id' => null]);
    });

    it('creates no account when the bonus cannot be recorded', function () {
        PointTransaction::creating(fn () => throw new RuntimeException('history unavailable'));

        $response = $this->postJson('/api/auth/register', registerPayload());

        $response->assertServerError();
        $this->assertDatabaseCount('users', 0);
    });

    it('rejects invalid input', function (array $overrides, string $field) {
        User::factory()->create(['email' => 'taken@example.com']);

        $response = $this->postJson('/api/auth/register', registerPayload($overrides));

        $response->assertUnprocessable()->assertOnlyJsonValidationErrors([$field]);
        $this->assertDatabaseCount('users', 1);
    })->with([
        'no name' => [['name' => ''], 'name'],
        'name too long' => [['name' => str_repeat('a', 101)], 'name'],
        'not an email' => [['email' => 'nope'], 'email'],
        'email already used' => [['email' => 'taken@example.com'], 'email'],
        'confirmation differs' => [['password_confirmation' => 'something-else'], 'password'],
        'password shorter than eight' => [['password' => 'seven77', 'password_confirmation' => 'seven77'], 'password'],
    ]);
});

describe('token protected routes', function () {
    it('refuses a request without a token', function (string $method, string $url) {
        $response = $this->json($method, $url);

        $response->assertUnauthorized()->assertExactJson(['status' => 401, 'message' => 'Unauthenticated']);
    })->with([
        'me' => ['GET', '/api/auth/me'],
        'logout' => ['POST', '/api/auth/logout'],
    ]);

    it('logs out by revoking only the token in use', function () {
        $member = User::factory()->create();
        $current = $member->createToken('api')->plainTextToken;
        $other = $member->createToken('api')->plainTextToken;

        $this->withToken($current)->postJson('/api/auth/logout')->assertOk();

        $this->assertDatabaseCount('personal_access_tokens', 1);
        // The guard keeps the resolved user between requests of one test.
        $this->app['auth']->forgetGuards();
        $this->withToken($current)->getJson('/api/auth/me')->assertUnauthorized();
        $this->app['auth']->forgetGuards();
        $this->withToken($other)->getJson('/api/auth/me')->assertOk();
    });
});
