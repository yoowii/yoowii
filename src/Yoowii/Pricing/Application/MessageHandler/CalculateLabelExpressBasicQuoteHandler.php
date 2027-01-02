<?php

declare(strict_types=1);

namespace App\Yoowii\Pricing\Application\MessageHandler;

use App\Yoowii\Pricing\Application\LabelExpressBasicQuoteService;
use App\Yoowii\Pricing\Application\LabelExpressDesignSelection;
use App\Yoowii\Pricing\Application\Message\CalculateLabelExpressBasicQuote;
use App\Yoowii\Pricing\Application\RetailPrintPricingPolicyProvider;
use App\Yoowii\Pricing\Domain\LabelExpress\LabelDimensions;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;

/** Use synchronously for a quote; the message never contains the supplier token. */
#[AsMessageHandler]
final readonly class CalculateLabelExpressBasicQuoteHandler
{
    public function __construct(
        private LabelExpressBasicQuoteService $service,
        private RetailPrintPricingPolicyProvider $pricingPolicy,
        private string $token,
    ) {
    }

    /** @return array{currency: string, selected_quantity: int, offers: list<array{quantity: int, total: int, from: int}>, sheet_details?: array{labels_per_sheet: int, sheet_count: int}, shipping_date?: string} */
    public function __invoke(CalculateLabelExpressBasicQuote $message): array
    {
        if ('' === trim($this->token)) {
            throw new \RuntimeException('Le service de prix Label Express est indisponible.');
        }

        return $this->service->quote(
            new LabelDimensions($message->width, $message->height),
            LabelExpressDesignSelection::fromItems($message->quantity, $message->designs)->distribution(),
            $message->material,
            $message->printingType,
            $message->shape,
            $message->corner,
            $this->token,
            $this->pricingPolicy->get(),
            $message->includeQuantityOffers,
            $message->extended,
        );
    }
}
