<?php

declare(strict_types=1);

namespace App\Yoowii\HappyCms\UI\Security;

use Adeliom\SyliusHappyCMSPlugin\Block\AccordionBlockType;
use Adeliom\SyliusHappyCMSPlugin\Block\CtaBlockType;
use Adeliom\SyliusHappyCMSPlugin\Block\GalleryBlockType;
use Adeliom\SyliusHappyCMSPlugin\Block\KeyFeaturesBlockType;
use Adeliom\SyliusHappyCMSPlugin\Block\SeoBlockType;
use Adeliom\SyliusHappyCMSPlugin\Block\TextCtaBlockType;
use Adeliom\SyliusHappyCMSPlugin\Block\TextImageCtaBlockType;
use Adeliom\SyliusHappyCMSPlugin\Block\WysiwygBlockType;
use Adeliom\SyliusHappyCMSPlugin\Event\Block\BlockRender;
use Symfony\Component\HtmlSanitizer\HtmlSanitizer;
use Symfony\Component\HtmlSanitizer\HtmlSanitizerConfig;

/** Sanitizes the native block fields used as HTML or link targets before Twig renders them. */
final readonly class BlockRenderSanitizer
{
    private HtmlSanitizer $sanitizer;

    public function __construct()
    {
        $config = (new HtmlSanitizerConfig())
            ->allowSafeElements()
            ->allowAttribute('class', '*')
            ->allowRelativeLinks()
            ->allowRelativeMedias()
            ->allowMediaSchemes(['http', 'https'])
            ->withMaxInputLength(1_000_000);
        $this->sanitizer = new HtmlSanitizer($config);
    }

    public function sanitize(BlockRender $event): void
    {
        $block = $event->getBlock();
        if (!$block instanceof AccordionBlockType && !$block instanceof CtaBlockType && !$block instanceof GalleryBlockType &&
            !$block instanceof KeyFeaturesBlockType && !$block instanceof SeoBlockType && !$block instanceof TextCtaBlockType &&
            !$block instanceof TextImageCtaBlockType && !$block instanceof WysiwygBlockType) {
            return;
        }
        $htmlTitle = $block instanceof TextCtaBlockType || $block instanceof TextImageCtaBlockType;
        $event->setData($this->sanitizeFields($event->getData(), $htmlTitle));
    }

    public function sanitizeHtml(string $html): string
    {
        return $this->sanitizer->sanitize($html);
    }

    /**
     * @param array<array-key, mixed> $data
     *
     * @return array<array-key, mixed>
     */
    private function sanitizeFields(array $data, bool $htmlTitle): array
    {
        foreach ($data as $key => $value) {
            if (is_array($value)) {
                $data[$key] = $this->sanitizeFields($value, $htmlTitle);
            } elseif (is_string($value) && (in_array($key, ['content', 'wysiwyg', 'item_content'], true) || ('title' === $key && $htmlTitle))) {
                $data[$key] = $this->sanitizeHtml($value);
            } elseif (is_string($value) && 'link' === $key) {
                $data[$key] = $this->safeLink($value);
            }
        }

        return $data;
    }

    public function safeHeroLink(string $value): string
    {
        $value = $this->safeLink($value);
        if ('' === $value || str_starts_with($value, '//')) {
            return '';
        }
        if (str_starts_with($value, '/') || str_starts_with($value, '#')) {
            return $value;
        }
        $scheme = strtolower((string) parse_url($value, \PHP_URL_SCHEME));
        if (in_array($scheme, ['http', 'https'], true)) {
            return filter_var($value, \FILTER_VALIDATE_URL) ? $value : '';
        }

        return in_array($scheme, ['mailto', 'tel'], true) && strlen($value) > strlen($scheme) + 1 ? $value : '';
    }

    public function safeLink(string $value): string
    {
        $decoded = html_entity_decode(trim($value), \ENT_QUOTES | \ENT_HTML5, 'UTF-8');
        if ('' === $decoded || preg_match('/[\\x00-\\x20\\x7f\\\\\\\\]/', $decoded)) {
            return '';
        }
        $scheme = parse_url($decoded, \PHP_URL_SCHEME);
        if (false === $scheme || (is_string($scheme) && !in_array(strtolower($scheme), ['http', 'https', 'mailto', 'tel'], true))) {
            return '';
        }

        return $decoded;
    }
}
