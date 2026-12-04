<?php

namespace Tests\Unit;

use App\Http\Controllers\Auth\LoginCodeController;
use App\Support\TrustedDevices;
use PHPUnit\Framework\TestCase;

class SignInHelpersTest extends TestCase
{
    public function test_device_labels_are_short_and_readable(): void
    {
        $this->assertSame('Chrome · Windows', TrustedDevices::label('Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0 Safari/537.36'));
        $this->assertSame('Edge · Windows', TrustedDevices::label('Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0 Safari/537.36 Edg/131.0'));
        $this->assertSame('Safari · iPhone', TrustedDevices::label('Mozilla/5.0 (iPhone; CPU iPhone OS 18_0 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/18.0 Mobile/15E148 Safari/604.1'));
        $this->assertSame('Chrome · Android', TrustedDevices::label('Mozilla/5.0 (Linux; Android 14) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0 Mobile Safari/537.36'));
        $this->assertSame('Unknown browser', TrustedDevices::label(''));
    }

    public function test_email_is_masked_on_the_code_screen(): void
    {
        $this->assertSame('a•••••@maurisafe.com', LoginCodeController::maskEmail('aicha.ba@maurisafe.com'));
        $this->assertSame('b•@x.mr', LoginCodeController::maskEmail('bo@x.mr'));
    }
}
