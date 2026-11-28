<?php

declare(strict_types=1);

namespace App\Yoowii\HappyCms\UI\Admin\Cmf;

use Adeliom\SyliusHappyCMSPlugin\Admin\Cmf\RouteAdmin as BaseRouteAdmin;
use App\Yoowii\HappyCms\Infrastructure\Entity\Cmf\Route;

class RouteAdmin extends BaseRouteAdmin
{
    public static function getSubscribedServices(): array
    {
        return [];
    }

    public static function getName(): string
    {
        return 'sylius_happy_cms_route_admin';
    }

    public static function getEntityFqcn(): string
    {
        return Route::class;
    }
}
