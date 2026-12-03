<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Models\Product;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

/**
 * Фонове завдання сповіщення після створення товару (лабораторна №9).
 */
class SendProductCreatedNotificationJob implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    public function __construct(public readonly Product $product) {}

    public function handle(): void
    {
        // TODO: реалізувати сповіщення (наприклад, сповіщення клієнта про новий товар).
        // Для лабораторної роботи №9 — ключова мета: диспетчеризація Job у сервісі.
        //
        // if ($this->product->user_id !== null) {
        //     Notification::route('database', $this->product->user_id)
        //         ->notify(new ProductCreatedNotification($this->product));
        // }
    }
}
