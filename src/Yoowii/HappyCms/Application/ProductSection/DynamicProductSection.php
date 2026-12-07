<?php

declare(strict_types=1);

namespace App\Yoowii\HappyCms\Application\ProductSection;

use App\Entity\Order\OrderItem;
use App\Entity\Product\Product;
use Doctrine\ORM\EntityManagerInterface;
use Sylius\Component\Core\Model\ChannelInterface;
use Sylius\Component\Core\Model\ProductInterface;
use Sylius\Component\Core\Model\ProductVariantInterface;
use Symfony\Contracts\Cache\CacheInterface;
use Symfony\Contracts\Cache\ItemInterface;

/** Public catalogue selections; cache contains product codes only, never orders or customer data. */
final readonly class DynamicProductSection
{
    public function __construct(
        private EntityManagerInterface $em,
        private ProductSectionResolver $resolver,
        private CacheInterface $cache,
    ) {
    }

    /** @return list<ProductInterface> */
    public function products(string $source, ChannelInterface $channel, string $locale, int $limit, ?int $days): array
    {
        $channelCode = $channel->getCode();
        if (null === $channelCode || !in_array($source, ['best_sellers', 'recently_ordered'], true)) {
            return [];
        }
        $key = 'cms_products_' . hash('sha256', json_encode([$channelCode, $locale, $source, $days, $limit], \JSON_THROW_ON_ERROR));
        $codes = $this->cache->get($key, function (ItemInterface $item) use ($source, $channel, $days): array {
            $item->expiresAfter(300);

            return $this->orderCodes($source, $channel, $days);
        });
        if ([] === $codes) {
            return [];
        }
        $result = [];
        foreach (array_chunk($codes, 100) as $chunk) {
            $found = $this->em->createQueryBuilder()
                ->select('product', 'translation', 'variant', 'pricing', 'productChannel')
                ->from(Product::class, 'product')
                ->leftJoin('product.translations', 'translation')
                ->leftJoin('product.channels', 'productChannel')
                ->leftJoin('product.variants', 'variant')
                ->leftJoin('variant.channelPricings', 'pricing')
                ->where('product.code IN (:codes)')
                ->setParameter('codes', $chunk)
                ->getQuery()->getResult();
            if (!is_array($found)) {
                continue;
            }
            $indexed = [];
            foreach ($found as $product) {
                if ($product instanceof ProductInterface && null !== $product->getCode()) {
                    $indexed[$product->getCode()] = $product;
                }
            }
            foreach ($chunk as $code) {
                $product = $indexed[$code] ?? null;
                if (!$product instanceof ProductInterface) {
                    continue;
                }
                $variant = $this->firstEnabledVariant($product);
                if (!$this->resolver->isVisibleWithVariant($product, $channel, $locale, $variant)) {
                    continue;
                }
                $result[] = $product;
                if (count($result) >= $limit) {
                    return $result;
                }
            }
        }

        return $result;
    }

    /** @return list<string> */
    private function orderCodes(string $source, ChannelInterface $channel, ?int $days): array
    {
        $query = $this->em->createQueryBuilder()
            ->select('product.code AS code')
            ->addSelect('SUM(item.quantity) AS HIDDEN quantitySold')
            ->addSelect('MAX(sale.checkoutCompletedAt) AS HIDDEN lastOrdered')
            ->from(OrderItem::class, 'item')
            ->join('item.order', 'sale')
            ->join('item.variant', 'variant')
            ->join('variant.product', 'product')
            ->where('sale.channel = :channel')
            ->andWhere('sale.state IN (:states)')
            ->andWhere('sale.paymentState = :paid')
            ->andWhere('sale.checkoutState = :completed')
            ->andWhere('sale.checkoutCompletedAt IS NOT NULL')
            ->setParameter('channel', $channel)
            ->setParameter('states', ['new', 'fulfilled'])
            ->setParameter('paid', 'paid')
            ->setParameter('completed', 'completed')
            ->groupBy('product.id, product.code')
            ->orderBy('best_sellers' === $source ? 'quantitySold' : 'lastOrdered', 'DESC')
            ->addOrderBy('product.id', 'DESC');
        if (null !== $days) {
            $query->andWhere('sale.checkoutCompletedAt >= :since')
                ->setParameter('since', new \DateTimeImmutable(sprintf('-%d days', $days)));
        }

        return $this->codes($query->getQuery()->getArrayResult());
    }

    private function firstEnabledVariant(ProductInterface $product): ?ProductVariantInterface
    {
        $variants = array_values(array_filter($product->getVariants()->toArray(), static fn ($variant): bool => $variant instanceof ProductVariantInterface && $variant->isEnabled()));
        usort($variants, static fn (ProductVariantInterface $a, ProductVariantInterface $b): int => [$a->getPosition(), $a->getId()] <=> [$b->getPosition(), $b->getId()]);

        return $variants[0] ?? null;
    }

    /** @param array<array-key, mixed> $rows
     * @return list<string>
     */
    private function codes(array $rows): array
    {
        $codes = [];
        foreach ($rows as $row) {
            if (is_array($row) && isset($row['code']) && is_string($row['code'])) {
                $codes[] = $row['code'];
            }
        }

        return $codes;
    }
}
