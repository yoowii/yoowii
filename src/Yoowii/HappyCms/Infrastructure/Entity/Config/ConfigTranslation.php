<?php

declare(strict_types=1);

namespace App\Yoowii\HappyCms\Infrastructure\Entity\Config;

use Adeliom\SyliusHappyCMSPlugin\Entity\Config\ConfigTranslation as BaseConfigTranslation;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'sylius_happy_cms__config_translation')]
class ConfigTranslation extends BaseConfigTranslation
{
}
