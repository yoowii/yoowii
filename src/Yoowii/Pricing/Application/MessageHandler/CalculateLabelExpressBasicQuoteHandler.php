<?php

declare(strict_types=1);

namespace App\Yoowii\Pricing\Application\MessageHandler;

use App\Yoowii\Pricing\Application\LabelExpressBasicQuoteService;
use App\Yoowii\Pricing\Application\Message\CalculateLabelExpressBasicQuote;
use App\Yoowii\Pricing\Application\RetailPrintPricingPolicyProvider;
use App\Yoowii\Pricing\Domain\LabelExpress\LabelDesignDistribution;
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

    /** @return array{currency: string, selected_quantity: int, offers: list<array{quantity: int, total: int}>} */
    public function __invoke(CalculateLabelExpressBasicQuote $message): array
    {
        if ('' === trim($this->token)) {
            throw new \RuntimeException('Le service de prix Label Express est indisponible.');
        }

        return $this->service->quote(
            new LabelDimensions($message->width, $message->height),
            new LabelDesignDistribution($message->quantity, [$message->quantity]),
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
