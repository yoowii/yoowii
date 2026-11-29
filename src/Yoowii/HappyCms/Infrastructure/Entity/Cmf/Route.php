<?php

declare(strict_types=1);

namespace App\Yoowii\HappyCms\Infrastructure\Entity\Cmf;

use Adeliom\SyliusHappyCMSPlugin\Entity\Cmf\Route as BaseRoute;
use App\Yoowii\HappyCms\Infrastructure\Repository\Cmf\RouteRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: RouteRepository::class)]
#[ORM\Table(name: 'sylius_happy_cms__route')]
class Route extends BaseRoute
{
}
