<?php

namespace Tests\Unit;

use App\Core\Csrf;
use PHPUnit\Framework\TestCase;

/**
 * Unit tests for the CSRF token helper.
 */
class CsrfTest extends TestCase
{
    protected function setUp(): void
    {
        $_SESSION = [];
    }

    public function testTokenIsStableWithinASession(): void
    {
        $first = Csrf::token();
        $second = Csrf::token();

        $this->assertSame($first, $second);
        // 32 random bytes rendered as hex is 64 characters.
        $this->assertSame(64, strlen($first));
    }

    public function testValidTokenPasses(): void
    {
        $token = Csrf::token();

        $this->assertTrue(Csrf::validate($token));
    }

    public function testWrongTokenFails(): void
    {
        Csrf::token();

        $this->assertFalse(Csrf::validate('not-the-token'));
    }

    public function testNullTokenFails(): void
    {
        Csrf::token();

        $this->assertFalse(Csrf::validate(null));
    }

    public function testValidationFailsWhenNoTokenWasIssued(): void
    {
        // Fresh session, no token generated yet.
        $this->assertFalse(Csrf::validate('anything'));
    }
}
