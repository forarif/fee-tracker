<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Sanctum uses the session cookie only for requests that come from the React app.
        $this->withHeader('Origin', 'http://localhost:5180');
    }

    public function test_user_can_log_in_and_see_their_role(): void
    {
        $user = User::factory()->admin()->create();

        $this->postJson('/api/login', ['email' => $user->email, 'password' => 'password'])
            ->assertOk()
            ->assertExactJson(['data' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'role' => 'admin',
            ]]);

        $this->assertAuthenticatedAs($user, 'web');
    }

    public function test_login_fails_with_a_wrong_password(): void
    {
        $user = User::factory()->create();

        $this->postJson('/api/login', ['email' => $user->email, 'password' => 'wrong'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('email');

        $this->assertGuest('web');
    }

    public function test_login_is_blocked_after_five_attempts(): void
    {
        $user = User::factory()->create();

        for ($attempt = 1; $attempt <= 5; $attempt++) {
            $this->postJson('/api/login', ['email' => $user->email, 'password' => 'wrong'])
                ->assertUnprocessable();
        }

        // Even the correct password has to wait now.
        $this->postJson('/api/login', ['email' => $user->email, 'password' => 'password'])
            ->assertTooManyRequests();
    }

    public function test_guests_cannot_use_the_api(): void
    {
        $this->getJson('/api/me')->assertUnauthorized();
        $this->getJson('/api/dashboard')->assertUnauthorized();
        $this->getJson('/api/students')->assertUnauthorized();
        $this->postJson('/api/logout')->assertUnauthorized();

        // Opening the link directly in a browser must also give 401, not a redirect or an error page.
        $this->get('/api/me')->assertUnauthorized();
    }

    public function test_user_can_log_out(): void
    {
        $this->actingAs(User::factory()->create(), 'web');

        $this->postJson('/api/logout')->assertNoContent();

        $this->assertGuest('web');
    }
}
