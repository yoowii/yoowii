<?php

declare(strict_types=1);

namespace App\Yoowii\Pricing\Application;

use App\Yoowii\Pricing\Application\Message\CalculateLabelExpressBasicQuote;
use App\Yoowii\Pricing\Domain\LabelExpress\LabelDimensions;
use App\Yoowii\Pricing\Domain\PricingSnapshot;
use App\Yoowii\Pricing\Domain\Quote\QuoteSource;
use App\Yoowii\Pricing\Domain\Quote\QuoteTrace;
use App\Yoowii\Sourcing\Domain\Model\SupplierProductMappingVersion;
use App\Yoowii\Sourcing\Domain\Model\SupplierRoute;
use Symfony\Component\Messenger\MessageBusInterface;
use Symfony\Component\Messenger\Stamp\HandledStamp;

/** Creates an immutable server-priced snapshot for the restricted basic calculator. */
final readonly class LabelExpressBasicPricingSnapshotCreator
{
    public function __construct(
        private MessageBusInterface $bus,
        private LabelExpressBasicQuoteRequestBuilder $builder,
        private RetailPrintPricingPolicyProvider $pricingPolicy,
        private ?LabelExpressExtendedQuoteRequestBuilder $extendedBuilder = null,
    ) {
    }

    public function create(
        string $productCode,
        string $definitionCode,
        SupplierProductMappingVersion $mapping,
        SupplierRoute $route,
        CalculateLabelExpressBasicQuote $message,
        \DateTimeImmutable $at,
    ): PricingSnapshot {
        return $this->createWithOffers($productCode, $definitionCode, $mapping, $route, $message, $at)['snapshot'];
    }

    /** @return array{snapshot: PricingSnapshot, offers: list<array{quantity: int, total: int, from: int}>, sheet_details?: array{labels_per_sheet: int, sheet_count: int}, shipping_date?: string} */
    public function createWithOffers(
        string $productCode,
        string $definitionCode,
        SupplierProductMappingVersion $mapping,
        SupplierRoute $route,
        CalculateLabelExpressBasicQuote $message,
        \DateTimeImmutable $at,
    ): array {
        $mappingConfiguration = $mapping->configurationMapping();
        $yoowii = $mappingConfiguration['yoowii'] ?? null;
        $definition = $mapping->printProductDefinition();
        if (
            1 !== preg_match('/^PRINT_[A-Z0-9_]+$/D', $definitionCode) ||
            $mapping->yoowiiProductCode() !== $productCode ||
            $route->yoowiiProductCode() !== $productCode ||
            $mapping->supplierProduct() !== $route->supplierProduct() ||
            'labelexpress' !== $mapping->supplierProduct()->supplier()->code() ||
            !is_array($yoowii) || 'labelexpress_labels' !== ($yoowii['configurator_driver'] ?? null) ||
            !$mapping->isEffectiveAt($at) || null === $mapping->publishedAt() || $mapping->publishedAt() > $at || null !== $mapping->archivedAt() ||
            !$route->isEligibleFor($productCode, $at) ||
            (null !== $definition && $definition->productCode() !== $definitionCode)
        ) {
            throw new \DomainException('Le sourcing Label Express est indisponible.');
        }

        // Record exactly the supplier fields used by the same validated builder as the handler.
        $dimensions = new LabelDimensions($message->width, $message->height);
        $designs = LabelExpressDesignSelection::fromItems($message->quantity, $message->designs)->distribution();
        if (null !== $message->extended && null === $this->extendedBuilder) {
            throw new \LogicException('Le calcul étendu est indisponible.');
        }
        $request = null === $message->extended
            ? $this->builder->build($dimensions, $designs, $message->material, $message->printingType, $message->shape, $message->corner)
            : $this->extendedBuilder->buildFromPayload($message->extended, $dimensions, $designs, $message->material, $message->printingType, $message->shape, $message->corner);
        $handled = $this->bus->dispatch($message)->last(HandledStamp::class);
        $result = $handled?->getResult();
        $offers = is_array($result) ? ($result['offers'] ?? null) : null;
        $offer = null;
        $validatedOffers = [];
        if (is_array($offers) && array_is_list($offers)) {
            foreach ($offers as $candidate) {
                if (!is_array($candidate) || !is_int($candidate['quantity'] ?? null) || !is_int($candidate['total'] ?? null) || !is_int($candidate['from'] ?? null) || $candidate['quantity'] < 1 || $candidate['total'] < 1 || $candidate['from'] < 1) {
                    throw new \RuntimeException('Le devis Label Express est indisponible.');
                }
                $validatedOffers[] = ['quantity' => $candidate['quantity'], 'total' => $candidate['total'], 'from' => $candidate['from']];
                if ($candidate['quantity'] === $message->quantity) {
                    if (null !== $offer) {
                        throw new \RuntimeException('Le devis Label Express est indisponible.');
                    }
                    $offer = $candidate;
                }
            }
        }
        if (
            !is_array($result) || 'EUR' !== ($result['currency'] ?? null) ||
            $message->quantity !== ($result['selected_quantity'] ?? null) ||
            !is_array($offer)
        ) {
            throw new \RuntimeException('Le devis Label Express est indisponible.');
        }

        $sheetDetails = $result['sheet_details'] ?? null;
        if (!is_array($sheetDetails) || !is_int($sheetDetails['labels_per_sheet'] ?? null) || !is_int($sheetDetails['sheet_count'] ?? null) || $sheetDetails['labels_per_sheet'] < 1 || $sheetDetails['sheet_count'] < 1) {
            $sheetDetails = null;
        } else {
            $sheetDetails = ['labels_per_sheet' => $sheetDetails['labels_per_sheet'], 'sheet_count' => $sheetDetails['sheet_count']];
        }

        $shippingDate = $result['shipping_date'] ?? null;
        if (is_string($shippingDate)) {
            $parsedDate = \DateTimeImmutable::createFromFormat('!Y-m-d', $shippingDate);
            if (false === $parsedDate || $parsedDate->format('Y-m-d') !== $shippingDate) {
                $shippingDate = null;
            }
        } else {
            $shippingDate = null;
        }

        $price = $offer['total'];
        $snapshot = new PricingSnapshot(
            'print.labelexpress_basic',
            sprintf('%s@%s', $this->pricingPolicy->get()->version(), $mapping->version()),
            [
                'product_code' => $definitionCode,
                'options' => [
                    'width' => $message->width,
                    'height' => $message->height,
                    'quantity' => $message->quantity,
                    'material_type' => $message->material,
                    'type_of_printing' => $message->printingType,
                    'shape' => $message->shape,
                    'corner_type' => $message->corner,
                ],
                ...(null === $message->extended ? [] : ['label_express' => $message->extended]),
                ...(null === $message->designs ? [] : ['label_express_designs' => LabelExpressDesignSelection::fromItems($message->quantity, $message->designs)->items()]),
                'sourcing' => [
                    'supplier_code' => 'labelexpress',
                    'supplier_product_code' => $mapping->supplierProduct()->code(),
                    'mapping_version' => $mapping->version(),
                    'configurator' => 'labelexpress_labels',
                    'provider_quantity' => $request['quantity'],
                    'provider_parameters' => $request['parameters'],
                ],
            ],
            ['total' => $price],
            $price,
            'EUR',
            $at,
            new QuoteTrace(QuoteSource::LabelExpressApi, 'labelexpress', $mapping->supplierProduct()->code(), $mapping->version(), null, bin2hex(random_bytes(16)), $at),
        );

        return ['snapshot' => $snapshot->withSourcingRoute($route->id(), $route->priority()), 'offers' => $validatedOffers, ...($sheetDetails === null ? [] : ['sheet_details' => $sheetDetails]), ...($shippingDate === null ? [] : ['shipping_date' => $shippingDate])];
    }
}
