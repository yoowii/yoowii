<?php

declare(strict_types=1);

namespace App\Yoowii\HappyCms\UI\Admin\Cmf;

use Adeliom\SyliusHappyCMSPlugin\Admin\Cmf\RedirectRouteAdmin as BaseRedirectRouteAdmin;
use App\Yoowii\HappyCms\Infrastructure\Entity\Cmf\RedirectRoute;

class RedirectRouteAdmin extends BaseRedirectRouteAdmin
{
    public static function getSubscribedServices(): array
    {
        return [];
    }

    public static function getName(): string
    {
        return 'sylius_happy_cms_redirect_route_admin';
    }

    public static function getEntityFqcn(): string
    {
        return RedirectRoute::class;
    }
}
