<?php

declare(strict_types=1);

namespace App\Yoowii\HappyCms\Infrastructure\Entity\Config;

use Adeliom\SyliusHappyCMSPlugin\Entity\Config\Config as BaseConfig;
use Adeliom\SyliusHappyCMSPlugin\Entity\Config\ConfigTranslationInterface;
use App\Yoowii\HappyCms\Infrastructure\Repository\Config\ConfigRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: ConfigRepository::class)]
#[ORM\Table(name: 'sylius_happy_cms__config')]
class Config extends BaseConfig
{
    protected function createTranslation(): ConfigTranslationInterface
    {
        return new ConfigTranslation();
    }

    public static function getTranslationClass(): string
    {
        return ConfigTranslation::class;
    }
}
