<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Jobs\SendProductCreatedNotificationJob;
use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * Feature-тест (лаб. 9): наскрізний конвеєр Route → FormRequest → Policy → Service → БД → Job.
 */
class ProductCrudRefactoringTest extends TestCase
{
    use RefreshDatabase;

    public function test_authenticated_user_can_create_product_via_api_and_dispatch_job(): void
    {
        Queue::fake();

        $user = User::factory()->create();
        $category = Category::factory()->create();
        Sanctum::actingAs($user);

        $response = $this->postJson('/api/v1/products', $this->payload($category, 'LAB9-API-001'));

        $response->assertStatus(201)
            ->assertJsonPath('data.sku', 'LAB9-API-001');

        $this->assertDatabaseHas('products', [
            'sku' => 'LAB9-API-001',
            'user_id' => $user->id,
        ]);
        Queue::assertPushed(SendProductCreatedNotificationJob::class, 1);
    }

    public function test_invalid_payload_neither_creates_product_nor_dispatches_job(): void
    {
        Queue::fake();

        $user = User::factory()->create();
        Sanctum::actingAs($user);

        // Порожнє тіло: FormRequest відхиляє запит ДО сервісу (422), тож БД і черга не чіпаються.
        $this->postJson('/api/v1/products', [])->assertStatus(422);

        $this->assertDatabaseCount('products', 0);
        Queue::assertNothingPushed();
    }

    public function test_web_and_api_controllers_produce_identical_database_state(): void
    {
        Queue::fake();

        $user = User::factory()->create();
        $category = Category::factory()->create();

        // 1. Створення через Web-форму (сесійна автентифікація, маршрут /shop).
        $this->actingAs($user)
            ->post(route('shop.store'), $this->payload($category, 'LAB9-WEB-001', 'Товар через Web'))
            ->assertRedirect(route('shop.index'));

        // 2. Створення через REST API (Bearer-токен Sanctum), ті самі дані.
        Sanctum::actingAs($user);
        $this->postJson('/api/v1/products', $this->payload($category, 'LAB9-API-002', 'Товар через API'))
            ->assertStatus(201);

        $this->assertDatabaseCount('products', 2);
        Queue::assertPushed(SendProductCreatedNotificationJob::class, 2);

        // Обидва контролери делегують один ProductService: результат збігається
        // за всіма полями, крім унікальних name/sku/id.
        $fields = ['user_id', 'category_id', 'price', 'stock_qty', 'description', 'is_active'];
        $web = Product::query()->where('sku', 'LAB9-WEB-001')->firstOrFail();
        $api = Product::query()->where('sku', 'LAB9-API-002')->firstOrFail();

        $this->assertSame($web->only($fields), $api->only($fields));
    }

    public function test_only_owner_can_update_product_through_web(): void
    {
        $owner = User::factory()->create();
        $stranger = User::factory()->create();
        $product = Product::factory()->create(['user_id' => $owner->id]);

        $this->actingAs($stranger)
            ->put(route('shop.update', $product), $this->payload($product->category, $product->sku, 'Чуже оновлення'))
            ->assertForbidden();

        $this->assertDatabaseMissing('products', ['id' => $product->id, 'name' => 'Чуже оновлення']);
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(Category $category, string $sku, string $name = 'Архітектурний курс Laravel'): array
    {
        return [
            'name' => $name,
            'sku' => $sku,
            'price' => 500.00,
            'stock_qty' => 5,
            'category_id' => $category->id,
            'description' => 'Створено в тесті ЛР 9',
            'is_active' => true,
        ];
    }
}
