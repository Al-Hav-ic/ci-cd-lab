<?php

declare(strict_types=1);

namespace App\Exceptions;

use DomainException;

/**
 * Порушення цілісності 1:M: категорію з товарами не видаляємо (лаб. 9).
 */
class CategoryHasProductsException extends DomainException
{
    public function __construct()
    {
        parent::__construct('Не можна видалити категорію, що містить товари. Спочатку перемістіть або видаліть їх.');
    }
}
