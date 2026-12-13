<?php

declare(strict_types=1);

namespace App\Yoowii\HappyCms\UI\Twig;

use Symfony\Component\HtmlSanitizer\HtmlSanitizer;
use Symfony\Component\HtmlSanitizer\HtmlSanitizerConfig;
use Twig\Extension\AbstractExtension;
use Twig\TwigFilter;

/** Sanitizes provider markup before it is embedded in an administrative or public page. */
final class OembedSanitizerExtension extends AbstractExtension
{
    private HtmlSanitizer $sanitizer;

    public function __construct()
    {
        $config = (new HtmlSanitizerConfig())
            ->allowSafeElements()
            ->allowElement('iframe', ['src', 'width', 'height', 'title', 'loading', 'allowfullscreen', 'referrerpolicy'])
            ->forceAttribute('iframe', 'sandbox', 'allow-scripts allow-presentation')
            ->allowAttribute('class', '*')
            ->allowRelativeLinks()
            ->allowMediaSchemes(['http', 'https'])
            ->withMaxInputLength(1_000_000);
        $this->sanitizer = new HtmlSanitizer($config);
    }

    public function getFilters(): array
    {
        return [new TwigFilter('yoowii_safe_oembed', [$this, 'sanitize'], ['is_safe' => ['html']])];
    }

    public function sanitize(string $html): string
    {
        return $this->sanitizer->sanitize($html);
    }
}
