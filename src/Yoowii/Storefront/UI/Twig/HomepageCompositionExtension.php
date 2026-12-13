<?php

declare(strict_types=1);

namespace App\Yoowii\Storefront\UI\Twig;

use App\Yoowii\Storefront\Application\Homepage\HomepageContentProvider;
use Twig\Extension\AbstractExtension;
use Twig\TwigFunction;

final class HomepageCompositionExtension extends AbstractExtension
{
    public function __construct(private readonly HomepageContentProvider $provider)
    {
    }

    public function getFunctions(): array
    {
        return [new TwigFunction('yoowii_homepage_blocks', $this->provider->blocks(...))];
    }
}
