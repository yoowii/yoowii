<?php

declare(strict_types=1);

namespace App\Yoowii\Pricing\UI\Http\Storefront\Controller;

use App\Entity\Product\Product;
use App\Entity\Product\ProductVariant;
use App\Yoowii\Commerce\Domain\FulfillmentType;
use App\Yoowii\Pricing\Application\LabelExpressBasicPricingSnapshotCreator;
use App\Yoowii\Pricing\Application\LabelExpressDesignSelection;
use App\Yoowii\Pricing\Application\LabelExpressQuoteContext;
use App\Yoowii\Pricing\Application\Message\CalculateLabelExpressBasicQuote;
use App\Yoowii\Pricing\Application\Quote\PrintQuoteStore;
use App\Yoowii\Pricing\Application\StorefrontPrintSourcingResolver;
use App\Yoowii\Pricing\UI\Http\Storefront\Form\LabelExpressBasicConfiguratorType;
use App\Yoowii\Sourcing\Domain\Model\SupplierProductMappingVersion;
use Sylius\Component\Channel\Context\ChannelContextInterface;
use Sylius\Component\Core\Model\ChannelInterface as CoreChannelInterface;
use Sylius\Component\Core\Repository\ProductRepositoryInterface;
use Sylius\Component\Currency\Context\CurrencyContextInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class LabelExpressQuoteController extends AbstractController
{
    /** @param ProductRepositoryInterface<Product> $productRepository */
    #[Route('/products/{productCode}/labelexpress/quote', name: 'yoowii_shop_labelexpress_quote', requirements: ['productCode' => '[A-Za-z0-9._-]+'], methods: ['POST'])]
    public function __invoke(
        string $productCode,
        Request $request,
        #[Autowire(service: 'sylius.repository.product')]
        ProductRepositoryInterface $productRepository,
        ChannelContextInterface $channelContext,
        CurrencyContextInterface $currencyContext,
        StorefrontPrintSourcingResolver $resolver,
        LabelExpressBasicPricingSnapshotCreator $creator,
        PrintQuoteStore $quoteStore,
    ): Response {
        $currentChannel = $channelContext->getChannel();
        if (!$currentChannel instanceof CoreChannelInterface) {
            throw new \LogicException('The configured channel must be a Sylius core channel.');
        }
        $product = $productRepository->findOneByChannelAndCode($currentChannel, $productCode);
        if (!$product instanceof Product || !$product->isEnabled() || !$product->hasChannel($currentChannel) || FulfillmentType::Print !== $product->getFulfillmentType()) {
            throw $this->createNotFoundException();
        }
        $now = new \DateTimeImmutable('now', new \DateTimeZone('UTC'));

        try {
            if ('EUR' !== $currencyContext->getCurrencyCode()) {
                throw new \DomainException('Ce devis est disponible uniquement en euros.');
            }
            $sourcing = $resolver->resolve($productCode, $now);
            $mapping = $sourcing->mapping();
            if ('labelexpress_labels' !== $sourcing->configuratorDriver() || !$mapping instanceof SupplierProductMappingVersion) {
                throw new \DomainException('Le configurateur Label Express est indisponible.');
            }
            $definitionCode = $sourcing->definitionCode() ?? $product->getPrintDefinitionCode();
            $variant = $product->getEnabledVariants()->first();
            if (!is_string($definitionCode) || !$variant instanceof ProductVariant || !$variant->isEnabled() || null === $variant->getCode()) {
                throw new \DomainException('Le produit configuré est indisponible.');
            }
            $form = $this->createForm(LabelExpressBasicConfiguratorType::class, null, [
                'csrf_token_id' => LabelExpressQuoteContext::csrfId($productCode, $mapping, $sourcing->route()),
            ]);
            $form->handleRequest($request);
            if (!$form->isSubmitted() || !$form->isValid()) {
                throw new \InvalidArgumentException('Vérifiez les champs du configurateur et réessayez.');
            }
            $data = $form->getData();
            if (!is_array($data) || !is_int($data['width'] ?? null) || !is_int($data['height'] ?? null) || !is_int($data['quantity'] ?? null) || !is_string($data['material'] ?? null) || !is_string($data['printing_type'] ?? null) || !is_string($data['shape'] ?? null) || (!is_string($data['corner'] ?? null) && null !== ($data['corner'] ?? null))) {
                throw new \InvalidArgumentException('Les données du configurateur sont invalides.');
            }
            $extended = null;
            if (null !== ($data['extended'] ?? null) && '' !== $data['extended']) {
                if (!is_string($data['extended']) || strlen($data['extended']) > 4096) {
                    throw new \InvalidArgumentException('Les options du configurateur sont invalides.');
                }

                try {
                    $decoded = json_decode($data['extended'], true, 16, \JSON_THROW_ON_ERROR);
                } catch (\JsonException) {
                    throw new \InvalidArgumentException('Les options du configurateur sont invalides.');
                }
                if (!is_array($decoded) || array_is_list($decoded)) {
                    throw new \InvalidArgumentException('Les options du configurateur sont invalides.');
                }
                foreach ($decoded as $key => $_value) {
                    if (!is_string($key)) {
                        throw new \InvalidArgumentException('Les options du configurateur sont invalides.');
                    }
                }
                /** @var array<string, mixed> $extended */
                $extended = $decoded;
            }
            $designs = null;
            if (null !== ($data['designs'] ?? null) && '' !== $data['designs']) {
                if (!is_string($data['designs']) || strlen($data['designs']) > 16384) {
                    throw new \InvalidArgumentException('La répartition des motifs est invalide.');
                }

                try {
                    $designs = json_decode($data['designs'], true, 16, \JSON_THROW_ON_ERROR);
                } catch (\JsonException) {
                    throw new \InvalidArgumentException('La répartition des motifs est invalide.');
                }
                if (!is_array($designs) || !array_is_list($designs)) {
                    throw new \InvalidArgumentException('La répartition des motifs est invalide.');
                }
            }
            $selection = LabelExpressDesignSelection::fromItems($data['quantity'], $designs);
            if (!$selection->complete() && !$request->isXmlHttpRequest()) {
                throw new \InvalidArgumentException('Complétez la répartition des motifs.');
            }
            $message = new CalculateLabelExpressBasicQuote($data['width'], $data['height'], $data['quantity'], $data['material'], $data['printing_type'], $data['shape'], $data['corner'] ?? null, $request->isXmlHttpRequest(), $extended, $designs);
            $priced = $creator->createWithOffers($productCode, $definitionCode, $mapping, $sourcing->route(), $message, $now);
            $snapshot = $priced['snapshot'];
            if (!$selection->complete()) {
                $selectedPrice = null;
                foreach ($priced['offers'] as $candidate) {
                    if ($candidate['quantity'] === $message->quantity) {
                        $selectedPrice = $candidate['total'];
                    }
                }
                if (null === $selectedPrice) {
                    throw new \RuntimeException('Le prix est indisponible.');
                }
                $html = sprintf('<div class="yoowii-print-quote"><p>Tarif calculé</p><strong>%s EUR</strong><p>HT</p></div>', number_format($selectedPrice / 100, 2, ',', ' '));

                return new JsonResponse(['offers' => $priced['offers'], 'selected_quantity' => $message->quantity, 'currency' => 'EUR', 'quote_html' => $html, 'sheet_details' => $priced['sheet_details'] ?? null, 'shipping_date' => $priced['shipping_date'] ?? null, 'ready' => false], Response::HTTP_OK, ['Cache-Control' => 'no-store']);
            }
            $token = $quoteStore->issue($variant->getCode(), $definitionCode, $snapshot, $now);

            if ($request->isXmlHttpRequest()) {
                $html = $this->renderView('shop/product/show/_print_quote.html.twig', ['pricing_snapshot' => $snapshot, 'quote_token' => $token]);

                return new JsonResponse(['offers' => $priced['offers'], 'selected_quantity' => $message->quantity, 'currency' => 'EUR', 'quote_html' => $html, 'sheet_details' => $priced['sheet_details'] ?? null, 'shipping_date' => $priced['shipping_date'] ?? null, 'ready' => true], Response::HTTP_OK, ['Cache-Control' => 'no-store']);
            }

            return $this->redirectToRoute('sylius_shop_product_show', ['slug' => $product->getSlug(), '_locale' => $request->getLocale(), 'print_quote' => $token, '_fragment' => 'yoowii-print-configurator']);
        } catch (\InvalidArgumentException|\DomainException $exception) {
            if ($request->isXmlHttpRequest()) {
                return new JsonResponse(['error' => $exception->getMessage()], Response::HTTP_BAD_REQUEST, ['Cache-Control' => 'no-store']);
            }
            $this->addFlash('danger', $exception->getMessage());
        } catch (\Throwable) {
            if ($request->isXmlHttpRequest()) {
                return new JsonResponse(['error' => 'Le prix ne peut pas être calculé pour le moment.'], Response::HTTP_SERVICE_UNAVAILABLE, ['Cache-Control' => 'no-store']);
            }
            $this->addFlash('danger', 'Le prix ne peut pas être calculé pour le moment.');
        }

        return $this->redirectToRoute('sylius_shop_product_show', ['slug' => $product->getSlug(), '_locale' => $request->getLocale(), '_fragment' => 'yoowii-print-configurator']);
    }
}
