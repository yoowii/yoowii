<?php

declare(strict_types=1);

namespace App\Yoowii\HappyCms\Application\ProductSection;

use App\Entity\Product\Product;
use Doctrine\ORM\EntityManagerInterface;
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
    public function latest(EntityManagerInterface $entityManager, ChannelInterface $channel, string $locale, int $limit, ?int $days = null): array
    {
        $query = $entityManager->createQueryBuilder()
            ->select('product')
            ->from(Product::class, 'product')
            ->innerJoin('product.translations', 'translation', 'WITH', 'translation.locale = :locale')
            ->andWhere(':channel MEMBER OF product.channels')
            ->andWhere('product.enabled = :enabled')
            ->setParameter('locale', $locale)
            ->setParameter('channel', $channel)
            ->setParameter('enabled', true)
            ->orderBy('product.createdAt', 'DESC')
            ->addOrderBy('product.id', 'DESC');
        if (null !== $days && $days > 0) {
            $query->andWhere('product.createdAt >= :since')
                ->setParameter('since', new \DateTimeImmutable(sprintf('-%d days', $days)));
        }

        $result = [];
        $offset = 0;
        $pageSize = max(24, $limit);
        do {
            $page = $query->setFirstResult($offset)->setMaxResults($pageSize)->getQuery()->getResult();
            if (!is_array($page)) {
                break;
            }
            foreach ($page as $product) {
                if ($product instanceof ProductInterface && $this->isVisible($product, $channel, $locale)) {
                    $result[] = $product;
                    if (count($result) >= max(1, $limit)) {
                        return $result;
                    }
                }
            }
            $offset += $pageSize;
        } while (count($page) === $pageSize);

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

    public function isVisible(ProductInterface $product, ChannelInterface $channel, string $locale): bool
    {
        return $this->isVisibleWithVariant($product, $channel, $locale, $this->variants->getVariant($product));
    }

    public function isVisibleWithVariant(ProductInterface $product, ChannelInterface $channel, string $locale, ?\Sylius\Component\Product\Model\ProductVariantInterface $variant): bool
    {
        if (!$product->isEnabled() || !$product->hasChannel($channel) || !$this->hasTranslation($product, $locale)) {
            return false;
        }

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
