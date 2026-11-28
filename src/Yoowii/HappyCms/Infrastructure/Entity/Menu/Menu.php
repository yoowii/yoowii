<?php

declare(strict_types=1);

namespace App\Yoowii\HappyCms\Infrastructure\Entity\Menu;

use Adeliom\SyliusHappyCMSPlugin\Entity\Menu\Menu as BaseMenu;
use App\Yoowii\HappyCms\Infrastructure\Repository\Menu\MenuRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: MenuRepository::class)]
#[ORM\Table(name: 'sylius_happy_cms__menu')]
class Menu extends BaseMenu
{
}
