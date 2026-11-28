<?php

declare(strict_types=1);

namespace App\Yoowii\HappyCms\UI\Admin\SharedBlock;

use Adeliom\SyliusHappyCMSPlugin\Admin\SharedBlock\SharedBlockAdmin as BaseSharedBlockAdmin;
use App\Yoowii\HappyCms\Infrastructure\Entity\SharedBlock\SharedBlock;

class SharedBlockAdmin extends BaseSharedBlockAdmin
{
    public static function getSubscribedServices(): array
    {
        return [];
    }

    public static function getName(): string
    {
        return 'sylius_happy_cms_shared_block_admin';
    }

    public static function getEntityFqcn(): string
    {
        return SharedBlock::class;
    }
}
