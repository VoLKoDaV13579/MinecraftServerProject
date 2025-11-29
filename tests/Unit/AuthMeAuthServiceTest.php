<?php

namespace Tests\Unit;

use App\Exceptions\AuthMeAuthException;
use App\Models\AuthMeUser;
use App\Repositories\AuthMeUserRepository;
use App\Services\AuthMeAuthService;
use App\Services\AuthMePasswordService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

class AuthMeAuthServiceTest extends TestCase
{
    use RefreshDatabase;

    private AuthMeAuthService $authService;
    private AuthMeUserRepository $userRepository;
    private AuthMePasswordService $passwordService;

    protected function setUp(): void
    {
        parent::setUp();
        $this->userRepository = app(AuthMeUserRepository::class);
        $this->passwordService = app(AuthMePasswordService::class);
        $this->authService = new AuthMeAuthService(
            $this->userRepository,
            $this->passwordService
        );
    }

    public function test_register_creates_new_user(): void
    {
        $request = Request::create('/api/register', 'POST', [], [], [], ['REMOTE_ADDR' => '127.0.0.1']);

        $userData = [
            'username' => 'TestUser',
            'password' => 'password123',
            'email' => 'test@example.com',
            'realname' => 'Test User'
        ];

        $user = $this->authService->register($userData, $request);

        $this->assertInstanceOf(AuthMeUser::class, $user);
        $this->assertEquals('testuser', $user->username);
        $this->assertEquals('test@example.com', $user->email);
        $this->assertEquals('Test User', $user->realname);
        $this->assertDatabaseHas('authme', [
            'username' => 'testuser',
            'email' => 'test@example.com'
        ]);
    }

    public function test_register_throws_exception_if_username_exists(): void
    {
        $this->expectException(AuthMeAuthException::class);
        $this->expectExceptionMessage('Пользователь с таким именем уже существует');

        AuthMeUser::factory()->create(['username' => 'testuser']);

        $request = Request::create('/api/register', 'POST', [], [], [], ['REMOTE_ADDR' => '127.0.0.1']);
        $userData = [
            'username' => 'TestUser',
            'password' => 'password123',
            'email' => 'new@example.com'
        ];

        $this->authService->register($userData, $request);
    }

    public function test_register_throws_exception_if_email_exists(): void
    {
        $this->expectException(AuthMeAuthException::class);
        $this->expectExceptionMessage('Пользователь с таким email уже существует');

        AuthMeUser::factory()->create(['email' => 'test@example.com']);

        $request = Request::create('/api/register', 'POST', [], [], [], ['REMOTE_ADDR' => '127.0.0.1']);
        $userData = [
            'username' => 'newuser',
            'password' => 'password123',
            'email' => 'test@example.com'
        ];

        $this->authService->register($userData, $request);
    }

    public function test_login_returns_user_and_token(): void
    {
        $user = AuthMeUser::factory()->create(['username' => 'testuser']);
        $user->password = $this->passwordService->hash('password123', 'testuser');
        $user->save();

        $request = Request::create('/api/login', 'POST', [], [], [], ['REMOTE_ADDR' => '127.0.0.1']);
        $credentials = [
            'username' => 'testuser',
            'password' => 'password123'
        ];

        $result = $this->authService->login($credentials, $request);

        $this->assertArrayHasKey('user', $result);
        $this->assertArrayHasKey('token', $result);
        $this->assertInstanceOf(AuthMeUser::class, $result['user']);
        $this->assertIsString($result['token']);
    }

    public function test_login_throws_exception_for_invalid_credentials(): void
    {
        $this->expectException(AuthMeAuthException::class);
        $this->expectExceptionMessage('Неверные учетные данные');

        $request = Request::create('/api/login', 'POST', [], [], [], ['REMOTE_ADDR' => '127.0.0.1']);
        $credentials = [
            'username' => 'nonexistent',
            'password' => 'wrongpassword'
        ];

        $this->authService->login($credentials, $request);
    }

    public function test_login_throws_exception_for_wrong_password(): void
    {
        $this->expectException(AuthMeAuthException::class);
        $this->expectExceptionMessage('Неверные учетные данные');

        $user = AuthMeUser::factory()->create(['username' => 'testuser']);
        $user->password = $this->passwordService->hash('password123', 'testuser');
        $user->save();

        $request = Request::create('/api/login', 'POST', [], [], [], ['REMOTE_ADDR' => '127.0.0.1']);
        $credentials = [
            'username' => 'testuser',
            'password' => 'wrongpassword'
        ];

        $this->authService->login($credentials, $request);
    }

    public function test_login_enforces_rate_limiting(): void
    {
        $this->expectException(AuthMeAuthException::class);
        $this->expectExceptionMessageMatches('/Слишком много попыток входа/');

        $request = Request::create('/api/login', 'POST', [], [], [], ['REMOTE_ADDR' => '127.0.0.1']);
        $credentials = [
            'username' => 'testuser',
            'password' => 'wrongpassword'
        ];

        // Attempt login 6 times to trigger rate limit
        for ($i = 0; $i < 6; $i++) {
            try {
                $this->authService->login($credentials, $request);
            } catch (AuthMeAuthException $e) {
                // Continue until rate limit is hit
            }
        }
    }

    public function test_update_profile_updates_realname(): void
    {
        $user = AuthMeUser::factory()->create(['realname' => 'Old Name']);

        $updatedUser = $this->authService->updateProfile($user, [
            'realname' => 'New Name'
        ]);

        $this->assertEquals('New Name', $updatedUser->realname);
    }

    public function test_update_profile_updates_email(): void
    {
        $user = AuthMeUser::factory()->create(['email' => 'old@example.com']);

        $updatedUser = $this->authService->updateProfile($user, [
            'email' => 'new@example.com'
        ]);

        $this->assertEquals('new@example.com', $updatedUser->email);
    }

    public function test_update_profile_throws_exception_for_duplicate_email(): void
    {
        $this->expectException(AuthMeAuthException::class);
        $this->expectExceptionMessage('Email уже используется другим пользователем');

        $user1 = AuthMeUser::factory()->create(['email' => 'user1@example.com']);
        $user2 = AuthMeUser::factory()->create(['email' => 'user2@example.com']);

        $this->authService->updateProfile($user1, [
            'email' => 'user2@example.com'
        ]);
    }

    public function test_change_password_updates_password(): void
    {
        $user = AuthMeUser::factory()->create();
        $user->password = $this->passwordService->hash('oldpassword', $user->username);
        $user->save();

        $result = $this->authService->changePassword($user, 'oldpassword', 'newpassword');

        $this->assertTrue($result);
        $user->refresh();
        $this->assertTrue($this->passwordService->verify('newpassword', $user->password, $user->username));
    }

    public function test_change_password_throws_exception_for_wrong_current_password(): void
    {
        $this->expectException(AuthMeAuthException::class);
        $this->expectExceptionMessage('Неверный текущий пароль');

        $user = AuthMeUser::factory()->create();
        $user->password = $this->passwordService->hash('oldpassword', $user->username);
        $user->save();

        $this->authService->changePassword($user, 'wrongpassword', 'newpassword');
    }

    public function test_change_password_throws_exception_if_same_password(): void
    {
        $this->expectException(AuthMeAuthException::class);
        $this->expectExceptionMessage('Новый пароль должен отличаться от текущего');

        $user = AuthMeUser::factory()->create();
        $user->password = $this->passwordService->hash('password123', $user->username);
        $user->save();

        $this->authService->changePassword($user, 'password123', 'password123');
    }

    protected function tearDown(): void
    {
        RateLimiter::clear('testuser|127.0.0.1');
        parent::tearDown();
    }
}
