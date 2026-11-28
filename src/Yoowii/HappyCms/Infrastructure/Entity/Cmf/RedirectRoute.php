<?php

declare(strict_types=1);

namespace App\Yoowii\HappyCms\Infrastructure\Entity\Cmf;

use Adeliom\SyliusHappyCMSPlugin\Entity\Cmf\RedirectRoute as BaseRedirectRoute;
use App\Yoowii\HappyCms\Infrastructure\Repository\Cmf\RedirectRouteRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: RedirectRouteRepository::class)]
#[ORM\Table(name: 'sylius_happy_cms__redirect_route')]
class RedirectRoute extends BaseRedirectRoute
{
}
