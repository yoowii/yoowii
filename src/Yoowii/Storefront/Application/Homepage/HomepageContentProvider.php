<?php

declare(strict_types=1);

namespace App\Yoowii\Storefront\Application\Homepage;

interface HomepageContentProvider
{
    /** @return list<object> */
    public function blocks(): array;
}
