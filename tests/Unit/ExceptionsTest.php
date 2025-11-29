<?php

namespace Tests\Unit;

use App\Exceptions\AuthMeAuthException;
use App\Exceptions\AuthMeValidationException;
use App\Exceptions\RateLimitException;
use App\Exceptions\UserNotFoundException;
use Tests\TestCase;

class ExceptionsTest extends TestCase
{
    public function test_auth_exception_has_default_message_and_status(): void
    {
        $exception = new AuthMeAuthException();

        $this->assertEquals('Authentication failed', $exception->getMessage());
        $this->assertEquals(401, $exception->getStatusCode());
    }

    public function test_auth_exception_accepts_custom_message(): void
    {
        $exception = new AuthMeAuthException('Custom error message');

        $this->assertEquals('Custom error message', $exception->getMessage());
    }

    public function test_auth_exception_accepts_custom_status_code(): void
    {
        $exception = new AuthMeAuthException('Error', 403);

        $this->assertEquals(403, $exception->getStatusCode());
    }

    public function test_auth_exception_render_returns_json_response(): void
    {
        $exception = new AuthMeAuthException('Test error', 401, 1001);

        $response = $exception->render();

        $this->assertEquals(401, $response->getStatusCode());
        $data = $response->getData(true);
        $this->assertFalse($data['success']);
        $this->assertEquals('Test error', $data['message']);
        $this->assertEquals(1001, $data['error_code']);
    }

    public function test_user_not_found_exception_exists(): void
    {
        $this->assertTrue(class_exists(UserNotFoundException::class));
    }

    public function test_validation_exception_exists(): void
    {
        $this->assertTrue(class_exists(AuthMeValidationException::class));
    }

    public function test_rate_limit_exception_exists(): void
    {
        $this->assertTrue(class_exists(RateLimitException::class));
    }
}
