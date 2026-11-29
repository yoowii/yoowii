<?php

declare(strict_types=1);

namespace App\Yoowii\HappyCms\UI\Admin\Menu;

use Adeliom\SyliusHappyCMSPlugin\Admin\Menu\MenuItemAdmin as BaseMenuItemAdmin;
use App\Yoowii\HappyCms\Infrastructure\Entity\Menu\MenuItem;

class MenuItemAdmin extends BaseMenuItemAdmin
{
    public static function getSubscribedServices(): array
    {
        return [];
    }

    public static function getName(): string
    {
        return 'sylius_happy_cms_menu_item_admin';
    }

    public static function getEntityFqcn(): string
    {
        return MenuItem::class;
    }
}
