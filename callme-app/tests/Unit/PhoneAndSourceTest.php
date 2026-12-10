<?php

namespace Tests\Unit;

use App\Services\PhoneNormalizer;
use App\Services\SourceDetector;
use Tests\TestCase;

class PhoneAndSourceTest extends TestCase
{
    public function test_moroccan_numbers_are_normalized(): void
    {
        $this->assertSame('+212612345678', PhoneNormalizer::normalize('0612345678', 'MA'));
        $this->assertSame('+212712345678', PhoneNormalizer::normalize('07 12 34 56 78', 'MA'));
        $this->assertSame('+212612345678', PhoneNormalizer::normalize('00212612345678', 'MA'));
        $this->assertSame('+212612345678', PhoneNormalizer::normalize('+212 6-12-34-56-78', 'MA'));
        $this->assertSame('+212612345678', PhoneNormalizer::normalize('212612345678', 'MA'));
    }

    public function test_invalid_numbers_return_null(): void
    {
        $this->assertNull(PhoneNormalizer::normalize('12345', 'MA'));
        $this->assertNull(PhoneNormalizer::normalize('abc', 'MA'));
        $this->assertNull(PhoneNormalizer::normalize('', 'MA'));
    }

    public function test_other_default_country(): void
    {
        $this->assertSame('+966501234567', PhoneNormalizer::normalize('0501234567', 'SA'));
    }

    public function test_source_detection(): void
    {
        $this->assertSame('tiktok', SourceDetector::detect(['ttclid' => 'x']));
        $this->assertSame('tiktok', SourceDetector::detect(['utm_source' => 'TikTok']));
        $this->assertSame('facebook', SourceDetector::detect(['fbclid' => 'x']));
        $this->assertSame('facebook', SourceDetector::detect(['utm_source' => 'fb']));
        $this->assertSame('instagram', SourceDetector::detect(['utm_source' => 'ig', 'fbclid' => 'x']));
        $this->assertSame('instagram', SourceDetector::detect(['utm_source' => 'instagram']));
        $this->assertSame('other', SourceDetector::detect(['utm_source' => 'google']));
        $this->assertSame('other', SourceDetector::detect([]));
        $this->assertFalse(SourceDetector::hasTracking([]));
        $this->assertTrue(SourceDetector::hasTracking(['fbclid' => 'x']));
    }
}
