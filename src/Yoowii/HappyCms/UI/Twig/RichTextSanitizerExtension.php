<?php

declare(strict_types=1);

namespace App\Yoowii\HappyCms\UI\Twig;

use App\Yoowii\HappyCms\UI\Security\BlockRenderSanitizer;
use Twig\Extension\AbstractExtension;
use Twig\TwigFilter;

/** Shares the native block policy with the vendor's TinyMCE display templates. */
final class RichTextSanitizerExtension extends AbstractExtension
{
    public function __construct(private readonly BlockRenderSanitizer $sanitizer)
    {
    }

    public function getFilters(): array
    {
        return [
            new TwigFilter('yoowii_safe_rich_text', [$this->sanitizer, 'sanitizeHtml'], ['is_safe' => ['html']]),
            new TwigFilter('yoowii_safe_link', [$this->sanitizer, 'safeLink']),
        ];
    }
}
