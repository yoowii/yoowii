<?php

declare(strict_types=1);

namespace App\Yoowii\HappyCms\Application\ProductSection;

use Sylius\Component\Core\Model\ChannelInterface;
use Sylius\Component\Core\Model\ProductInterface;
use Sylius\Component\Core\Model\ProductTranslationInterface;
use Sylius\Component\Core\Model\ProductVariantInterface;
use Sylius\Component\Core\Model\TaxonInterface;
use Sylius\Component\Core\Repository\ProductRepositoryInterface;
use Sylius\Component\Product\Resolver\ProductVariantResolverInterface;

/** Resolves CMS selections using the same channel and taxon rules as the shop catalogue. */
final readonly class ProductSectionResolver
{
    /** @param ProductRepositoryInterface<ProductInterface> $products */
    public function __construct(private ProductRepositoryInterface $products, private ProductVariantResolverInterface $variants)
    {
    }

    /**
     * @param list<string> $codes
     *
     * @return list<ProductInterface>
     */
    public function manual(array $codes, ChannelInterface $channel, string $locale, int $limit): array
    {
        $result = [];
        foreach (array_unique($codes) as $code) {
            $product = $this->products->findOneByChannelAndCode($channel, $code);
            if (null === $product || !$this->isVisible($product, $channel, $locale)) {
                continue;
            }
            $result[] = $product;
            if (count($result) >= max(1, $limit)) {
                break;
            }
        }

        return $result;
    }

    /** @return list<ProductInterface> */
    public function taxon(TaxonInterface $taxon, ChannelInterface $channel, string $locale, int $limit, bool $descendants = false): array
    {
        $products = $this->products->createShopListQueryBuilder($channel, $taxon, $locale, [], $descendants)->getQuery()->getResult();

        $result = [];
        foreach (is_array($products) ? $products : [] as $product) {
            if (!$product instanceof ProductInterface || !$this->isVisible($product, $channel, $locale)) {
                continue;
            }
            $code = $product->getCode();
            if (null === $code || isset($result[$code])) {
                continue;
            }
            $result[$code] = $product;
            if (count($result) >= max(1, $limit)) {
                break;
            }
        }

        return array_values($result);
    }

    private function isVisible(ProductInterface $product, ChannelInterface $channel, string $locale): bool
    {
        if (!$product->isEnabled() || !$product->hasChannel($channel) || !$this->hasTranslation($product, $locale)) {
            return false;
        }
        $variant = $this->variants->getVariant($product);

        return $variant instanceof ProductVariantInterface && $variant->isEnabled() && null !== $variant->getChannelPricingForChannel($channel);
    }

    private function hasTranslation(ProductInterface $product, string $locale): bool
    {
        foreach ($product->getTranslations() as $translation) {
            if ($translation instanceof ProductTranslationInterface && $translation->getLocale() === $locale && null !== $translation->getSlug() && '' !== $translation->getSlug()) {
                return true;
            }
        }

        return false;
    }
}
