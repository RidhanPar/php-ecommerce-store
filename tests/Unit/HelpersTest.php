<?php

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;

/**
 * Unit tests for the global helper functions in app/Core/helpers.php.
 */
class HelpersTest extends TestCase
{
    public function testEscapesHtmlSpecialCharacters(): void
    {
        $this->assertSame('&lt;script&gt;', e('<script>'));
        $this->assertSame('Tom &amp; Jerry', e('Tom & Jerry'));
        $this->assertSame('&quot;quoted&quot;', e('"quoted"'));
    }

    public function testEscapeHandlesNull(): void
    {
        $this->assertSame('', e(null));
    }

    public function testMoneyFormatsPenceAsPounds(): void
    {
        $this->assertSame('£12.99', money(1299));
        $this->assertSame('£0.00', money(0));
        $this->assertSame('£1,000.00', money(100000));
    }

    public function testCsrfFieldContainsTheToken(): void
    {
        $_SESSION = [];
        $html = csrf_field();

        $this->assertStringContainsString('name="_csrf"', $html);
        $this->assertStringContainsString(\App\Core\Csrf::token(), $html);
    }
}
