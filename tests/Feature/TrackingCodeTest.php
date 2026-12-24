<?php

namespace Tests\Feature;

use App\Repairs\TrackingCode;
use Tests\TestCase;

class TrackingCodeTest extends TestCase
{
    protected bool $install = false;

    public function test_codes_avoid_look_alike_characters(): void
    {
        $codes = array_map(fn () => TrackingCode::generate(), range(1, 200));

        foreach ($codes as $code) {
            $this->assertMatchesRegularExpression('/^[2-9A-HJKMNP-Z]{10}$/', $code);
        }

        $this->assertCount(200, array_unique($codes));
        $this->assertSame(31, strlen(TrackingCode::ALPHABET));
        $this->assertSame(0, strlen(preg_replace('/[^01OIL]/', '', TrackingCode::ALPHABET)));
    }

    public function test_typing_is_forgiven(): void
    {
        $this->assertSame('ABCDE-23456', TrackingCode::format('ABCDE23456'));

        foreach (['ABCDE23456', 'abcde-23456', '  abcde 23456 ', 'ABCDE–23456', 'ab cd e-23-456'] as $typed) {
            $this->assertSame('ABCDE23456', TrackingCode::normalize($typed));
        }

        foreach ([null, '', 'ABCDE2345', 'ABCDE234567', 'ABCDE2345O', 'ABCDE2345!', 'İBCDE23456'] as $typed) {
            $this->assertNull(TrackingCode::normalize($typed));
        }
    }
}
