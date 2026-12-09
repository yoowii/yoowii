<?php

declare(strict_types=1);

namespace App\Yoowii\HappyCms\Infrastructure\Entity\Page;

use Adeliom\SyliusHappyCMSPlugin\Entity\ContentBlock\ContentBlockInterface;
use Adeliom\SyliusHappyCMSPlugin\Entity\Page\Page as BasePage;
use Adeliom\SyliusHappyCMSPlugin\Entity\Page\PageTranslationInterface;
use App\Yoowii\HappyCms\Infrastructure\Repository\Page\PageRepository;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: PageRepository::class)]
#[ORM\Table(name: 'sylius_happy_cms__page')]
class Page extends BasePage
{
    #[ORM\Column(name: 'yoowii_homepage_composition', type: 'boolean', options: ['default' => false])]
    private bool $yoowiiHomepageComposition = false;

    public function isYoowiiHomepageComposition(): bool
    {
        return $this->yoowiiHomepageComposition;
    }

    public function setYoowiiHomepageComposition(bool $enabled): void
    {
        $this->yoowiiHomepageComposition = $enabled;
    }

    #[ORM\OneToMany(targetEntity: PageContentBlock::class, mappedBy: 'contentOwner', cascade: ['persist', 'remove'], orphanRemoval: true)]
    #[ORM\OrderBy(['position' => 'ASC'])]
    protected Collection $contentBlocks;

    /**
     * @return class-string<ContentBlockInterface>
     */
    public static function getContentBlockClass(): string
    {
        return PageContentBlock::class;
    }

    protected function createTranslation(): PageTranslationInterface
    {
        return new PageTranslation();
    }

    public static function getTranslationClass(): string
    {
        return PageTranslation::class;
    }
}
