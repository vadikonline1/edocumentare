<?php

namespace Tests\Unit\Dosar;

use App\Services\Dosar\DosarCode;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

class DosarCodeTest extends TestCase
{
    #[Test]
    public function it_splits_plain_and_rd_codes(): void
    {
        $this->assertSame(['16689', '2022'], DosarCode::split('16689/2022'));
        $this->assertSame(['52316', '2024'], DosarCode::split('52316/RD/2024'));
        $this->assertSame(['52316', '2024'], DosarCode::split(' 52316 / RD / 2024 '));
    }

    #[Test]
    public function it_rejects_malformed_codes(): void
    {
        $this->assertNull(DosarCode::split('16689'));
        $this->assertNull(DosarCode::split('abc/2022'));
        $this->assertNull(DosarCode::split('16689/22'));
    }

    #[Test]
    public function it_matches_ignoring_rd_but_never_by_prefix(): void
    {
        $this->assertTrue(DosarCode::matches('52316/RD/2024', '52316', '2024'));
        $this->assertFalse(DosarCode::matches('5231/2024', '52316', '2024'));
        $this->assertFalse(DosarCode::matches('52316/2023', '52316', '2024'));
    }

    #[Test]
    public function it_builds_order_identity_from_digits_only(): void
    {
        $this->assertSame('123/2025', DosarCode::orderIdentity('123/P', '2025'));
        $this->assertSame('', DosarCode::orderIdentity('', '2025'));
        $this->assertSame('', DosarCode::orderIdentity('123', '25'));
    }
}
