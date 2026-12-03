<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Services\ProductService;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

/**
 * Unit-тест (лаб. 9): чиста бізнес-логіка ProductService без БД, HTTP і ядра Laravel.
 */
class ProductServiceTest extends TestCase
{
    private ProductService $service;

    protected function setUp(): void
    {
        parent::setUp();

        $this->service = new ProductService;
    }

    public function test_calculates_discounted_price_correctly(): void
    {
        $result = $this->service->calculateDiscountedPrice(1000.00, 15.0);

        $this->assertSame(850.00, $result);
    }

    public function test_zero_and_full_discount_boundaries(): void
    {
        $this->assertSame(1000.00, $this->service->calculateDiscountedPrice(1000.00, 0.0));
        $this->assertSame(0.00, $this->service->calculateDiscountedPrice(1000.00, 100.0));
    }

    public function test_throws_exception_for_invalid_discount_percentage(): void
    {
        $this->expectException(InvalidArgumentException::class);

        $this->service->calculateDiscountedPrice(500.00, 120.0);
    }

    public function test_throws_exception_for_negative_discount_percentage(): void
    {
        $this->expectException(InvalidArgumentException::class);

        $this->service->calculateDiscountedPrice(500.00, -1.0);
    }
}
