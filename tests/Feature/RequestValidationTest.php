<?php

namespace Tests\Feature;

use App\Models\AuthMeUser;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RequestValidationTest extends TestCase
{
    use RefreshDatabase;

    public function test_register_validation_fails_without_username(): void
    {
        $response = $this->postJson('/api/v1/auth/register', [
            'password' => 'password123',
            'password_confirmation' => 'password123'
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors('username');
    }

    public function test_register_validation_fails_with_short_username(): void
    {
        $response = $this->postJson('/api/v1/auth/register', [
            'username' => 'ab',
            'password' => 'password123',
            'password_confirmation' => 'password123'
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors('username');
    }

    public function test_register_validation_fails_with_long_username(): void
    {
        $response = $this->postJson('/api/v1/auth/register', [
            'username' => str_repeat('a', 17),
            'password' => 'password123',
            'password_confirmation' => 'password123'
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors('username');
    }

    public function test_register_validation_fails_with_invalid_username_characters(): void
    {
        $response = $this->postJson('/api/v1/auth/register', [
            'username' => 'user@name',
            'password' => 'password123',
            'password_confirmation' => 'password123'
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors('username');
    }

    public function test_register_validation_fails_with_duplicate_username(): void
    {
        AuthMeUser::factory()->create(['username' => 'existinguser']);

        $response = $this->postJson('/api/v1/auth/register', [
            'username' => 'existinguser',
            'password' => 'password123',
            'password_confirmation' => 'password123'
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors('username');
    }

    public function test_register_validation_fails_without_password(): void
    {
        $response = $this->postJson('/api/v1/auth/register', [
            'username' => 'testuser'
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors('password');
    }

    public function test_register_validation_fails_with_short_password(): void
    {
        $response = $this->postJson('/api/v1/auth/register', [
            'username' => 'testuser',
            'password' => '12345',
            'password_confirmation' => '12345'
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors('password');
    }

    public function test_register_validation_fails_without_password_confirmation(): void
    {
        $response = $this->postJson('/api/v1/auth/register', [
            'username' => 'testuser',
            'password' => 'password123'
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors('password');
    }

    public function test_register_validation_fails_with_mismatched_password_confirmation(): void
    {
        $response = $this->postJson('/api/v1/auth/register', [
            'username' => 'testuser',
            'password' => 'password123',
            'password_confirmation' => 'different'
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors('password');
    }

    public function test_register_validation_fails_with_invalid_email(): void
    {
        $response = $this->postJson('/api/v1/auth/register', [
            'username' => 'testuser',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'email' => 'notanemail'
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors('email');
    }

    public function test_register_validation_fails_with_duplicate_email(): void
    {
        AuthMeUser::factory()->create(['email' => 'existing@example.com']);

        $response = $this->postJson('/api/v1/auth/register', [
            'username' => 'newuser',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'email' => 'existing@example.com'
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors('email');
    }

    public function test_login_validation_fails_without_username(): void
    {
        $response = $this->postJson('/api/v1/auth/login', [
            'password' => 'password123'
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors('username');
    }

    public function test_login_validation_fails_without_password(): void
    {
        $response = $this->postJson('/api/v1/auth/login', [
            'username' => 'testuser'
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors('password');
    }

    public function test_search_validation_requires_query(): void
    {
        $response = $this->getJson('/api/v1/users/search');

        $response->assertStatus(422);
    }

    public function test_update_profile_validates_email_format(): void
    {
        $user = AuthMeUser::factory()->create();

        $response = $this->actingAs($user, 'sanctum')
            ->putJson('/api/v1/auth/profile', [
                'email' => 'invalidemail'
            ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors('email');
    }

    public function test_change_password_validates_required_fields(): void
    {
        $user = AuthMeUser::factory()->create();

        $response = $this->actingAs($user, 'sanctum')
            ->putJson('/api/v1/auth/password', []);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['current_password', 'password']);
    }

    public function test_change_password_validates_password_confirmation(): void
    {
        $user = AuthMeUser::factory()->create();

        $response = $this->actingAs($user, 'sanctum')
            ->putJson('/api/v1/auth/password', [
                'current_password' => 'oldpassword',
                'password' => 'newpassword',
                'password_confirmation' => 'different'
            ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors('password');
    }

    public function test_change_password_validates_minimum_length(): void
    {
        $user = AuthMeUser::factory()->create();

        $response = $this->actingAs($user, 'sanctum')
            ->putJson('/api/v1/auth/password', [
                'current_password' => 'old',
                'password' => '123',
                'password_confirmation' => '123'
            ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors('password');
    }
}
