<?php

declare(strict_types=1);

namespace App\Yoowii\Storefront\Application\Homepage;

final class EmptyHomepageContentProvider implements HomepageContentProvider
{
    public function blocks(): array
    {
        return [];
    }
}
