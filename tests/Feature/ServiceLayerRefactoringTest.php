<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Customer;
use App\Models\Discount;
use App\Models\Order;
use App\Models\Product;
use App\Models\Review;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Регресійні тести рефакторингу ЛР 9 для сутностей Order, Review, Category, Discount.
 * Гарантують, що Web і API використовують один сервіс і однакові правила.
 */
class ServiceLayerRefactoringTest extends TestCase
{
    use RefreshDatabase;

    public function test_api_review_cannot_be_approved_by_client(): void
    {
        $product = Product::factory()->create();
        $customer = Customer::factory()->create();

        $response = $this->postJson('/reviews', [
            'product_id' => $product->id,
            'customer_id' => $customer->id,
            'rating' => 5,
            'text' => 'Спроба самоапруву через API',
            'is_approved' => true,
        ]);

        $response->assertStatus(201);
        $this->assertFalse((bool) Review::query()->firstOrFail()->is_approved);
    }

    public function test_web_and_api_order_totals_are_identical_with_discount(): void
    {
        $user = User::factory()->create();
        $product = Product::factory()->create(['price' => 100.00]);
        $customer = Customer::factory()->create();
        $discount = Discount::factory()->create(['percent' => 10]);

        // 1. Web-форма: одна позиція (product_id + quantity), знижка 10 %.
        $this->actingAs($user)
            ->post(route('manage.orders.store'), [
                'customer_id' => $customer->id,
                'product_id' => $product->id,
                'quantity' => 2,
                'discount_ids' => [$discount->id],
            ])
            ->assertRedirect();

        // 2. REST API: той самий заказ у масиві items.
        $this->postJson('/orders', [
            'customer_id' => $customer->id,
            'items' => [['product_id' => $product->id, 'quantity' => 2]],
            'discount_ids' => [$discount->id],
        ])->assertStatus(201);

        $orders = Order::query()->orderBy('id')->get();

        $this->assertCount(2, $orders);
        // 2 × 100 грн, знижка 10 % → разом 180 грн, знижка 20 грн — однаково для обох каналів.
        foreach ($orders as $order) {
            $this->assertEquals(20.0, (float) $order->discount_amount);
            $this->assertEquals(180.0, (float) $order->total_amount);
        }
    }

    public function test_category_with_products_cannot_be_deleted_via_web(): void
    {
        $user = User::factory()->create();
        $category = Category::factory()->create();
        Product::factory()->create(['category_id' => $category->id]);

        $this->actingAs($user)
            ->delete(route('manage.categories.destroy', $category))
            ->assertRedirect(route('manage.categories.index'))
            ->assertSessionHas('error');

        $this->assertDatabaseHas('categories', ['id' => $category->id]);
    }
}
