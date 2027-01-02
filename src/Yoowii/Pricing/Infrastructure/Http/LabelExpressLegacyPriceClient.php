<?php

declare(strict_types=1);

namespace App\Yoowii\Pricing\Infrastructure\Http;

use App\Yoowii\Pricing\Application\LabelExpressSupplierPriceGateway;
use App\Yoowii\Pricing\Domain\LabelExpress\LabelExpressSupplierPrice;
use Symfony\Component\Mime\Part\Multipart\FormDataPart;
use Symfony\Contracts\HttpClient\HttpClientInterface;

/** Experimental adapter for the endpoint used by the legacy WordPress integration. */
final readonly class LabelExpressLegacyPriceClient implements LabelExpressSupplierPriceGateway
{
    private const ENDPOINT = 'https://labelexpress.eu/en/label/index/webapi';

    private const FIELDS = [
        'width', 'height', 'material_type', 'type_of_printing', 'file_quantity', 'treatment',
        'treatment_painting_type', 'treatment_lamination_type', 'application_method', 'package',
        'thimble_radius', 'carton_count', 'thimble_count', 'winding_method', 'shape', 'corner_type',
        'resolution', 'resolution_value', 'perforation', 'theme_count', 'treatment_special_varnish',
        'treatment_special_foil', 'sheet_size',
        // TODO Label Express: confirm WebAPI handling of colour fields from the public calculator.
        'treatment_foil_3d_color', 'treatment_foil_3dmax_color',
    ];

    public function __construct(private HttpClientInterface $http)
    {
    }

    public function quote(array $parameters, array $quantities, string $token, string $currency): array
    {
        if ('' === trim($token) || str_contains($token, "\r") || str_contains($token, "\n") || 'EUR' !== $currency || [] === $quantities || !array_is_list($quantities) || count($quantities) > 25) {
            throw new \InvalidArgumentException('Les paramètres de connexion ou les quantités sont invalides.');
        }
        $parts = [];
        foreach ($parameters as $key => $value) {
            if (!is_string($key) || !in_array($key, self::FIELDS, true) || (!is_string($value) && !is_int($value))) {
                throw new \InvalidArgumentException('Un paramètre fournisseur est invalide.');
            }
            $parts[] = [$key => (string) $value];
        }
        $requested = [];
        foreach ($quantities as $quantity) {
            if (!is_int($quantity) || $quantity < 1 || isset($requested[$quantity])) {
                throw new \InvalidArgumentException('Les quantités demandées sont invalides.');
            }
            $requested[$quantity] = true;
            $parts[] = ['cost[]' => (string) $quantity];
        }

        try {
            $form = new FormDataPart($parts);
            $response = $this->http->request('POST', self::ENDPOINT, [
                'headers' => array_merge($form->getPreparedHeaders()->toArray(), [
                    'Accept' => 'application/json',
                    'X-Requested-With' => 'XMLHttpRequest',
                    'Token' => $token,
                ]),
                'body' => $form->bodyToString(),
                'timeout' => 10,
                'max_duration' => 20,
                'max_redirects' => 0,
            ]);
            $status = $response->getStatusCode();
            $body = $response->getContent(false);
        } catch (\Throwable) {
            throw new \RuntimeException('Le service de prix Label Express est indisponible.');
        }

        if ($status < 200 || $status >= 300 || strlen($body) > 131072) {
            throw new \RuntimeException('Le service de prix Label Express a retourné une réponse invalide.');
        }

        try {
            $data = json_decode($body, true, 32, \JSON_THROW_ON_ERROR);
        } catch (\JsonException) {
            throw new \RuntimeException('Le service de prix Label Express a retourné une réponse invalide.');
        }
        if (!is_array($data) || !array_is_list($data) || count($data) !== count($requested)) {
            throw new \RuntimeException('Le service de prix Label Express a retourné une réponse incomplète.');
        }
        $prices = [];
        $seen = [];
        foreach ($data as $row) {
            if (!is_array($row) || !is_int($row['quantity'] ?? null) || !isset($requested[$row['quantity']]) || isset($seen[$row['quantity']]) || !is_array($row['price'] ?? null)) {
                throw new \RuntimeException('Une proposition de prix fournisseur est invalide.');
            }
            $price = $row['price'];
            if (array_key_exists('currency', $price) && $price['currency'] !== $currency) {
                throw new \RuntimeException('La devise retournée par Label Express est invalide.');
            }
            $amount = $this->minorUnits($price['amount'] ?? null);
            $seen[$row['quantity']] = true;
            // The public calculator exposes these fields; the legacy WebAPI may omit them.
            $labelsPerSheet = $this->positiveInt($row['sheet_label_count'] ?? null);
            $sheetCount = $this->positiveInt($row['sheet_count'] ?? null);
            if (null === $labelsPerSheet || null === $sheetCount) {
                $labelsPerSheet = null;
                $sheetCount = null;
            }
            $prices[] = new LabelExpressSupplierPrice($row['quantity'], $amount, $currency, $labelsPerSheet, $sheetCount);
        }

        return $prices;
    }

    private function positiveInt(mixed $value): ?int
    {
        if (is_int($value)) {
            return $value > 0 && $value <= 1000000 ? $value : null;
        }
        if (is_string($value) && 1 === preg_match('/^[1-9][0-9]{0,6}$/D', $value)) {
            $number = (int) $value;

            return $number <= 1000000 ? $number : null;
        }

        return null;
    }

    private function minorUnits(mixed $value): int
    {
        if (!is_string($value) && !is_float($value) && !is_int($value)) {
            throw new \RuntimeException('Le montant fournisseur est invalide.');
        }
        $decimal = (string) $value;
        if (1 !== preg_match('/^(0|[1-9][0-9]{0,8})(?:\.([0-9]{1,2}))?$/D', $decimal, $matches)) {
            throw new \RuntimeException('Le montant fournisseur est invalide.');
        }
        $amount = ((int) $matches[1] * 100) + (int) str_pad($matches[2] ?? '', 2, '0');
        if ($amount < 1) {
            throw new \RuntimeException('Le montant fournisseur est invalide.');
        }

        return $amount;
    }
}
