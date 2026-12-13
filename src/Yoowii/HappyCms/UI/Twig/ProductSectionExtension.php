<?php

declare(strict_types=1);

namespace App\Yoowii\HappyCms\UI\Twig;

use App\Entity\Product\Product;
use App\Entity\Taxonomy\Taxon;
use App\Yoowii\Commerce\Domain\FulfillmentType;
use App\Yoowii\HappyCms\Application\ProductSection\DynamicProductSection;
use App\Yoowii\HappyCms\Application\ProductSection\ProductSectionResolver;
use App\Yoowii\HappyCms\UI\Security\BlockRenderSanitizer;
use Doctrine\ORM\EntityManagerInterface;
use Sylius\Component\Channel\Context\ChannelContextInterface;
use Sylius\Component\Core\Model\ChannelInterface;
use Sylius\Component\Core\Model\ProductInterface;
use Sylius\Component\Locale\Context\LocaleContextInterface;
use Symfony\Component\HttpFoundation\RequestStack;
use Twig\Environment;
use Twig\Extension\AbstractExtension;
use Twig\Markup;
use Twig\TwigFunction;

final class ProductSectionExtension extends AbstractExtension
{
    public function __construct(
        private readonly ProductSectionResolver $resolver,
        private readonly DynamicProductSection $dynamic,
        private readonly ChannelContextInterface $channelContext,
        private readonly LocaleContextInterface $localeContext,
        private readonly EntityManagerInterface $entityManager,
        private readonly RequestStack $requests,
        private readonly BlockRenderSanitizer $sanitizer,
    ) {
    }

    public function getFunctions(): array
    {
        return [
            new TwigFunction('yoowii_section_products', $this->products(...)),
            new TwigFunction('yoowii_section_card', $this->card(...), ['needs_environment' => true, 'is_safe' => ['html']]),
            new TwigFunction('yoowii_section_safe_link', $this->sanitizer->safeLink(...)),
            new TwigFunction('yoowii_hero_safe_link', $this->sanitizer->safeHeroLink(...)),
        ];
    }

    /** @param array<string, mixed> $settings
     * @return list<ProductInterface>
     */
    public function products(array $settings): array
    {
        $channel = $this->channelContext->getChannel();
        if (!$channel instanceof ChannelInterface) {
            return [];
        }
        $locale = $this->localeContext->getLocaleCode();
        $rawLimit = $settings['limit'] ?? 4;
        $limit = max(1, min(24, is_numeric($rawLimit) ? (int) $rawLimit : 4));
        $period = $settings['period'] ?? null;
        $days = is_string($period) && in_array($period, ['7', '30', '90'], true) ? (int) $period : null;
        $source = $settings['source'] ?? 'manual';
        if (is_string($source) && in_array($source, ['best_sellers', 'recently_ordered', 'promotions'], true)) {
            return $this->dynamic->products($source, $channel, $locale, $limit, $days);
        }
        if ('latest' === ($settings['source'] ?? 'manual')) {
            return $this->resolver->latest($this->entityManager, $channel, $locale, $limit, $days);
        }
        if ('taxon' === ($settings['source'] ?? 'manual')) {
            $code = $settings['taxon'] ?? null;
            $taxon = is_string($code) ? $this->entityManager->getRepository(Taxon::class)->findOneBy(['code' => $code]) : null;

            return $taxon instanceof Taxon ? $this->resolver->taxon($taxon, $channel, $locale, $limit, (bool) ($settings['descendants'] ?? false)) : [];
        }
        $codes = $settings['products'] ?? [];

        return $this->resolver->manual(is_array($codes) ? array_values(array_filter($codes, 'is_string')) : [], $channel, $locale, $limit);
    }

    public function card(Environment $twig, ProductInterface $product, bool $showPrice): Markup
    {
        $request = $this->requests->getCurrentRequest();
        $previous = $request?->attributes->get('_yoowii_product_section_price');
        $mode = !$showPrice ? 'hidden' : (($product instanceof Product && in_array($product->getFulfillmentType(), [FulfillmentType::Print, FulfillmentType::QuoteOnly], true)) ? 'configuration' : 'normal');
        $request?->attributes->set('_yoowii_product_section_price', $mode);

        try {
            return new Markup($twig->render('happy_cms/product_section_card.html.twig', ['product' => $product]), 'UTF-8');
        } finally {
            if (null === $previous) {
                $request?->attributes->remove('_yoowii_product_section_price');
            } else {
                $request->attributes->set('_yoowii_product_section_price', $previous);
            }
        }
    }
}
