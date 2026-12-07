<?php

declare(strict_types=1);

namespace App\Tests\Yoowii\HappyCms\Application\ProductSection;

use App\Yoowii\HappyCms\Application\ProductSection\ProductSectionResolver;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Query;
use Doctrine\ORM\QueryBuilder;
use PHPUnit\Framework\TestCase;
use Sylius\Component\Core\Model\ChannelInterface;
use Sylius\Component\Core\Model\ChannelPricingInterface;
use Sylius\Component\Core\Model\ProductInterface;
use Sylius\Component\Core\Model\ProductTranslationInterface;
use Sylius\Component\Core\Model\ProductVariantInterface;
use Sylius\Component\Core\Model\TaxonInterface;
use Sylius\Component\Core\Repository\ProductRepositoryInterface;
use Sylius\Component\Product\Resolver\ProductVariantResolverInterface;

final class ProductSectionResolverTest extends TestCase
{
    public function testLatestAppliesStableOrderingAndFiltersBeforeLimiting(): void
    {
        $channel = $this->createMock(ChannelInterface::class);
        $disabled = $this->product('fr_FR', 'disabled', false);
        $first = $this->product('fr_FR', 'first');
        $second = $this->product('fr_FR', 'second');
        $query = $this->createMock(Query::class);
        $query->method('getResult')->willReturn([$disabled, $first, $second]);
        $builder = $this->createMock(QueryBuilder::class);
        foreach (['select', 'from', 'innerJoin', 'andWhere', 'setParameter', 'setFirstResult', 'setMaxResults'] as $method) {
            $builder->method($method)->willReturnSelf();
        }
        $builder->expects(self::once())->method('orderBy')->with('product.createdAt', 'DESC')->willReturnSelf();
        $builder->expects(self::once())->method('addOrderBy')->with('product.id', 'DESC')->willReturnSelf();
        $builder->method('getQuery')->willReturn($query);
        $repository = $this->createMock(ProductRepositoryInterface::class);
        $entityManager = $this->createMock(EntityManagerInterface::class);
        $entityManager->method('createQueryBuilder')->willReturn($builder);
        $variant = $this->createMock(ProductVariantInterface::class);
        $variant->method('isEnabled')->willReturn(true);
        $variant->method('getChannelPricingForChannel')->willReturn($this->createMock(ChannelPricingInterface::class));
        $variants = $this->createMock(ProductVariantResolverInterface::class);
        $variants->method('getVariant')->willReturn($variant);

        self::assertSame([$first], (new ProductSectionResolver($repository, $variants))->latest($entityManager, $channel, 'fr_FR', 1, 7));
    }

    public function testManualSelectionKeepsOrderAndSkipsMissingAndUntranslatedProducts(): void
    {
        $channel = $this->createMock(ChannelInterface::class);
        $first = $this->product('fr_FR', 'first');
        $second = $this->product('fr_FR', 'second');
        $untranslated = $this->product('en_US', 'english');
        $disabled = $this->product('fr_FR', 'disabled', false);
        $repository = $this->createMock(ProductRepositoryInterface::class);
        $repository->method('findOneByChannelAndCode')->willReturnCallback(
            static fn (ChannelInterface $actualChannel, string $code): ?ProductInterface => match ($code) {
                'first' => $first,
                'second' => $second,
                'untranslated' => $untranslated,
                'disabled' => $disabled,
                default => null,
            },
        );

        $variant = $this->createMock(ProductVariantInterface::class);
        $variant->method('isEnabled')->willReturn(true);
        $variant->method('getChannelPricingForChannel')->willReturn($this->createMock(ChannelPricingInterface::class));
        $variants = $this->createMock(ProductVariantResolverInterface::class);
        $variants->method('getVariant')->willReturn($variant);
        $resolver = new ProductSectionResolver($repository, $variants);
        self::assertSame([$second, $first], $resolver->manual(['second', 'missing', 'untranslated', 'disabled', 'first', 'second'], $channel, 'fr_FR', 4));
        self::assertSame([$first], $resolver->manual(['first', 'second'], $channel, 'fr_FR', 1));
        self::assertSame([], $resolver->manual([], $channel, 'fr_FR', 4));
    }

    public function testManualSelectionRejectsProductsOutsideChannelOrWithoutChannelPricing(): void
    {
        $channel = $this->createMock(ChannelInterface::class);
        $outside = $this->product('fr_FR', 'outside', true, false);
        $unpriced = $this->product('fr_FR', 'unpriced');
        $repository = $this->createMock(ProductRepositoryInterface::class);
        $repository->method('findOneByChannelAndCode')->willReturnCallback(
            static fn (ChannelInterface $actualChannel, string $code): ?ProductInterface => match ($code) {
                'outside' => $outside,
                'unpriced' => $unpriced,
                default => null,
            },
        );
        $variant = $this->createMock(ProductVariantInterface::class);
        $variant->method('isEnabled')->willReturn(true);
        $variant->method('getChannelPricingForChannel')->willReturn(null);
        $variants = $this->createMock(ProductVariantResolverInterface::class);
        $variants->method('getVariant')->willReturn($variant);

        self::assertSame([], (new ProductSectionResolver($repository, $variants))->manual(['outside', 'unpriced'], $channel, 'fr_FR', 4));
    }

    public function testTaxonUsesShopQueryAndRemovesDuplicatesBeforeApplyingLimit(): void
    {
        $channel = $this->createMock(ChannelInterface::class);
        $taxon = $this->createMock(TaxonInterface::class);
        $first = $this->product('fr_FR', 'first');
        $second = $this->product('fr_FR', 'second');
        $query = $this->createMock(Query::class);
        $query->method('getResult')->willReturn([$first, $first, $second]);
        $builder = $this->createMock(QueryBuilder::class);
        $builder->method('getQuery')->willReturn($query);
        $repository = $this->createMock(ProductRepositoryInterface::class);
        $repository->expects(self::once())->method('createShopListQueryBuilder')
            ->with($channel, $taxon, 'fr_FR', [], true)->willReturn($builder);
        $variant = $this->createMock(ProductVariantInterface::class);
        $variant->method('isEnabled')->willReturn(true);
        $variant->method('getChannelPricingForChannel')->willReturn($this->createMock(ChannelPricingInterface::class));
        $variants = $this->createMock(ProductVariantResolverInterface::class);
        $variants->method('getVariant')->willReturn($variant);

        self::assertSame([$first, $second], (new ProductSectionResolver($repository, $variants))->taxon($taxon, $channel, 'fr_FR', 2, true));
    }

    private function product(string $locale, string $slug, bool $enabled = true, bool $inChannel = true): ProductInterface
    {
        $translation = $this->createMock(ProductTranslationInterface::class);
        $translation->method('getLocale')->willReturn($locale);
        $translation->method('getSlug')->willReturn($slug);
        $product = $this->createMock(ProductInterface::class);
        $product->method('getCode')->willReturn($slug);
        $product->method('isEnabled')->willReturn($enabled);
        $product->method('hasChannel')->willReturn($inChannel);
        $product->method('getTranslations')->willReturn(new ArrayCollection([$translation]));

        return $product;
    }
}
