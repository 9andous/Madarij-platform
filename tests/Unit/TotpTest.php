<?php

namespace Tests\Unit;

use App\Support\Auth\Base32;
use App\Support\Auth\Totp;
use PHPUnit\Framework\TestCase;

class TotpTest extends TestCase
{
    /**
     * The shared key of the RFC 6238 appendix B vectors, in base32.
     */
    private function rfcSecret(): string
    {
        return Base32::encode('12345678901234567890');
    }

    public function test_base32_round_trip(): void
    {
        $bytes = random_bytes(20);

        $this->assertSame($bytes, Base32::decode(Base32::encode($bytes)));
        $this->assertSame(32, strlen($this->rfcSecret()));
        $this->assertMatchesRegularExpression('/^[A-Z2-7]+$/', $this->rfcSecret());
    }

    public function test_codes_match_rfc_6238_vectors(): void
    {
        // Last six digits of the SHA-1 vectors in RFC 6238 appendix B.
        $vectors = [59 => '287082', 1111111109 => '081804', 1234567890 => '005924', 2000000000 => '279037'];

        foreach ($vectors as $time => $code) {
            $this->assertSame($code, Totp::code($this->rfcSecret(), $time));
        }
    }

    public function test_verify_allows_one_step_of_drift_and_blocks_replay(): void
    {
        $now = 1_800_000_000;
        $code = Totp::code($this->rfcSecret(), $now);
        $step = intdiv($now, Totp::PERIOD);

        $this->assertSame($step, Totp::verify($this->rfcSecret(), $code, $now));
        $this->assertSame($step, Totp::verify($this->rfcSecret(), $code, $now + Totp::PERIOD));
        $this->assertNull(Totp::verify($this->rfcSecret(), $code, $now + 3 * Totp::PERIOD));
        $this->assertNull(Totp::verify($this->rfcSecret(), $code, $now, $step));
        $this->assertNull(Totp::verify($this->rfcSecret(), 'abcdef', $now));
    }
}
