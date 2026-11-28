<?php

declare(strict_types=1);

namespace App\Yoowii\HappyCms\UI\Admin\Page;

use Adeliom\SyliusHappyCMSPlugin\Admin\Page\PageAdmin as BasePageAdmin;
use App\Yoowii\HappyCms\Infrastructure\Entity\Page\Page;

class PageAdmin extends BasePageAdmin
{
    public static function getSubscribedServices(): array
    {
        return [];
    }

    public static function getName(): string
    {
        return 'sylius_happy_cms_page_admin';
    }

    public static function getEntityFqcn(): string
    {
        return Page::class;
    }
}
