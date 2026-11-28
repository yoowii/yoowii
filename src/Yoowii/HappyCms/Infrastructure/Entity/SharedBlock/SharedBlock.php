<?php

declare(strict_types=1);

namespace App\Yoowii\HappyCms\Infrastructure\Entity\SharedBlock;

use Adeliom\SyliusHappyCMSPlugin\Entity\SharedBlock\SharedBlock as BaseSharedBlock;
use Adeliom\SyliusHappyCMSPlugin\Entity\SharedBlock\SharedBlockTranslationInterface;
use App\Yoowii\HappyCms\Infrastructure\Repository\SharedBlock\SharedBlockRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: SharedBlockRepository::class)]
#[ORM\Table(name: 'sylius_happy_cms__shared_block')]
class SharedBlock extends BaseSharedBlock
{
    protected function createTranslation(): SharedBlockTranslationInterface
    {
        return new SharedBlockTranslation();
    }

    public static function getTranslationClass(): string
    {
        return SharedBlockTranslation::class;
    }
}
