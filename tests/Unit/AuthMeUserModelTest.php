<?php

namespace Tests\Unit;

use App\Models\AuthMeUser;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthMeUserModelTest extends TestCase
{
    use RefreshDatabase;

    public function test_model_has_correct_table_name(): void
    {
        $user = new AuthMeUser();

        $this->assertEquals('authme', $user->getTable());
    }

    public function test_model_has_correct_primary_key(): void
    {
        $user = new AuthMeUser();

        $this->assertEquals('id', $user->getKeyName());
    }

    public function test_model_does_not_use_timestamps(): void
    {
        $user = new AuthMeUser();

        $this->assertFalse($user->usesTimestamps());
    }

    public function test_get_formatted_reg_date_returns_correct_format(): void
    {
        $timestamp = strtotime('2024-01-15 12:30:00') * 1000;
        $user = AuthMeUser::factory()->create(['regdate' => $timestamp]);

        $formatted = $user->getFormattedRegDate();

        $this->assertStringContainsString('2024-01-15', $formatted);
    }

    public function test_get_formatted_reg_date_returns_null_for_zero(): void
    {
        $user = AuthMeUser::factory()->create(['regdate' => 0]);

        $formatted = $user->getFormattedRegDate();

        $this->assertNull($formatted);
    }

    public function test_get_formatted_last_login_returns_correct_format(): void
    {
        $timestamp = strtotime('2024-01-15 14:45:00') * 1000;
        $user = AuthMeUser::factory()->create(['lastlogin' => $timestamp]);

        $formatted = $user->getFormattedLastLogin();

        $this->assertStringContainsString('2024-01-15', $formatted);
    }

    public function test_get_formatted_last_login_returns_null_for_zero(): void
    {
        $user = AuthMeUser::factory()->create(['lastlogin' => 0]);

        $formatted = $user->getFormattedLastLogin();

        $this->assertNull($formatted);
    }

    public function test_is_online_returns_true_when_logged(): void
    {
        $user = AuthMeUser::factory()->online()->create();

        $this->assertTrue($user->isOnline());
    }

    public function test_is_online_returns_false_when_not_logged(): void
    {
        $user = AuthMeUser::factory()->offline()->create();

        $this->assertFalse($user->isOnline());
    }

    public function test_get_coordinates_returns_correct_structure(): void
    {
        $user = AuthMeUser::factory()->create([
            'x' => 100.5,
            'y' => 64.0,
            'z' => -200.75,
            'world' => 'world',
            'yaw' => 90.0,
            'pitch' => 45.0
        ]);

        $coordinates = $user->getCoordinates();

        $this->assertIsArray($coordinates);
        $this->assertEquals(100.5, $coordinates['x']);
        $this->assertEquals(64.0, $coordinates['y']);
        $this->assertEquals(-200.75, $coordinates['z']);
        $this->assertEquals('world', $coordinates['world']);
        $this->assertEquals(90.0, $coordinates['yaw']);
        $this->assertEquals(45.0, $coordinates['pitch']);
    }

    public function test_password_is_hidden_in_array(): void
    {
        $user = AuthMeUser::factory()->create(['password' => 'hashedpassword']);

        $array = $user->toArray();

        $this->assertArrayNotHasKey('password', $array);
    }

    public function test_get_auth_identifier_name_returns_username(): void
    {
        $user = new AuthMeUser();

        $this->assertEquals('username', $user->getAuthIdentifierName());
    }

    public function test_get_auth_identifier_returns_username_value(): void
    {
        $user = AuthMeUser::factory()->create(['username' => 'testuser']);

        $this->assertEquals('testuser', $user->getAuthIdentifier());
    }

    public function test_get_auth_password_returns_password(): void
    {
        $user = AuthMeUser::factory()->create(['password' => 'hashedpassword']);

        $this->assertEquals('hashedpassword', $user->getAuthPassword());
    }

    public function test_fillable_attributes_can_be_mass_assigned(): void
    {
        $attributes = [
            'username' => 'testuser',
            'realname' => 'Test User',
            'password' => 'password',
            'email' => 'test@example.com',
            'ip' => '127.0.0.1',
            'regip' => '127.0.0.1',
            'world' => 'world',
            'x' => 0,
            'y' => 64,
            'z' => 0,
            'yaw' => 0,
            'pitch' => 0,
            'regdate' => time() * 1000,
            'lastlogin' => 0,
            'isLogged' => false
        ];

        $user = new AuthMeUser($attributes);

        $this->assertEquals('testuser', $user->username);
        $this->assertEquals('Test User', $user->realname);
        $this->assertEquals('test@example.com', $user->email);
    }

    public function test_casts_work_correctly(): void
    {
        $user = AuthMeUser::factory()->create([
            'x' => '100.5',
            'isLogged' => '1',
            'regdate' => '1234567890000'
        ]);

        $this->assertIsFloat($user->x);
        $this->assertIsBool($user->isLogged);
        $this->assertIsInt($user->regdate);
    }
}
