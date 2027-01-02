<?php

declare(strict_types=1);

namespace App\Yoowii\Pricing\Infrastructure\Http;

use App\Yoowii\Pricing\Application\LabelExpressSupplierPriceGateway;
use App\Yoowii\Pricing\Domain\LabelExpress\LabelExpressSupplierPrice;
use Symfony\Component\Mime\Part\Multipart\FormDataPart;
use Psr\Cache\CacheItemPoolInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;

/** Experimental adapter for the endpoint used by the legacy WordPress integration. */
final readonly class LabelExpressLegacyPriceClient implements LabelExpressSupplierPriceGateway
{
    private const ENDPOINT = 'https://labelexpress.eu/en/label/index/webapi';

    private const PUBLIC_CALCULATOR = 'https://labelexpress.eu/fr/calculateur-d-etiquettes.html?typ=arkusze';

    private const SESSION_CACHE_KEY = 'yoowii_labelexpress_public_sheet_session';

    private const SHIPPING_ENDPOINT = 'https://labelexpress.eu/fr/shipping-time/calculate';

    private const PUBLIC_SHEET_ENDPOINT = 'https://labelexpress.eu/fr/product/calculate-price/';

    private const FIELDS = [
        'width', 'height', 'material_type', 'type_of_printing', 'file_quantity', 'treatment',
        'treatment_painting_type', 'treatment_lamination_type', 'application_method', 'package',
        'thimble_radius', 'carton_count', 'thimble_count', 'winding_method', 'shape', 'corner_type',
        'resolution', 'resolution_value', 'perforation', 'theme_count', 'treatment_special_varnish',
        'treatment_special_foil', 'sheet_size',
        // TODO Label Express: confirm WebAPI handling of colour fields from the public calculator.
        'treatment_foil_3d_color', 'treatment_foil_3dmax_color',
    ];

    public function __construct(private HttpClientInterface $http, private ?CacheItemPoolInterface $cache = null)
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

        // The WebAPI and the public calculator have distinct contracts. Only sheet counts
        // come from the public endpoint; prices always come from the authenticated WebAPI.
        $sheetSize = $parameters['sheet_size'] ?? '';
        $selectedQuantity = $quantities[0];
        if ((is_int($sheetSize) || ctype_digit($sheetSize)) && (int) $sheetSize >= 0 && (int) $sheetSize <= 7) {
            foreach ($prices as $index => $price) {
                if ($price->quantity() !== $selectedQuantity || null !== $price->labelsPerSheet()) {
                    continue;
                }
                $counts = $this->publicSheetCounts($parameters, $selectedQuantity, (int) $sheetSize);
                if (null !== $counts) {
                    $prices[$index] = new LabelExpressSupplierPrice($price->quantity(), $price->amount(), $price->currency(), $counts['labels_per_sheet'], $counts['sheet_count']);
                }

                break;
            }
        }

        return $prices;
    }

    /** @param array<string, int|string> $parameters */
    public function shippingDate(array $parameters, int $quantity): ?string
    {
        $material = $parameters['material_type'] ?? null;
        if (!is_string($material) || 1 !== preg_match('/^[A-Z0-9_]{1,64}$/D', $material) || $quantity < 1 || $quantity > 1000000) {
            return null;
        }

        // TODO Label Express: confirm the public shipping flags for each finishing option.
        $fields = [
            'material_type' => $material,
            'treatment' => in_array($parameters['treatment'] ?? 'lack', ['lamination', 'painting'], true) ? '1' : '0',
            'treatment_3d' => in_array($parameters['treatment_special_varnish'] ?? 'none', ['varnish-3d', 'varnish-3dmax'], true)
                || in_array($parameters['treatment_special_foil'] ?? 'none', ['foil-3d', 'foil-3dmax'], true) ? '1' : '0',
            'perforation' => 'yes' === ($parameters['perforation'] ?? 'no') ? '1' : '0',
            'cost' => (string) $quantity,
            'product_id' => '84',
        ];

        try {
            $session = $this->publicSession();
            for ($attempt = 0; $attempt < 2; ++$attempt) {
                if (null === $session) {
                    return null;
                }
                $response = $this->http->request('POST', self::SHIPPING_ENDPOINT, [
                    'headers' => [
                        'Accept' => 'application/json',
                        'X-Requested-With' => 'XMLHttpRequest',
                        'Origin' => 'https://labelexpress.eu',
                        'Referer' => self::PUBLIC_CALCULATOR,
                        'Cookie' => 'cms_sid=' . $session['cookie'],
                        'X-CSRF-Token' => $session['csrf'],
                    ],
                    'body' => $fields,
                    'timeout' => 3,
                    'max_duration' => 5,
                    'max_redirects' => 0,
                ]);
                $status = $response->getStatusCode();
                $body = $response->getContent(false);
                if (strlen($body) > 131072) {
                    return null;
                }
                $data = json_decode($body, true, 32, \JSON_THROW_ON_ERROR);
                if (is_array($data) && 'csrf_mismatch' === ($data['code'] ?? null) && 0 === $attempt) {
                    $this->cache?->deleteItem(self::SESSION_CACHE_KEY);
                    $session = $this->publicSession();
                    continue;
                }
                if ($status < 200 || $status >= 300 || !is_array($data) || true !== ($data['success'] ?? null) || !is_string($data['ship_date'] ?? null)) {
                    return null;
                }
                $date = \DateTimeImmutable::createFromFormat('!d.m.Y', $data['ship_date']);

                return false !== $date && $date->format('d.m.Y') === $data['ship_date'] ? $date->format('Y-m-d') : null;
            }
        } catch (\Throwable) {
            return null;
        }

        return null;
    }

    /**
     * @param array<array-key, mixed> $parameters
     *
     * @return array{labels_per_sheet: int, sheet_count: int}|null
     */
    private function publicSheetCounts(array $parameters, int $quantity, int $sheetSize): ?array
    {
        // Product 84 and the 1–8 public sheet codes are from the supplier's public calculator.
        // Confirm their stability with Label Express when the calculator changes.
        $fields = [
            'product_id' => '84',
            'calculator_type' => 'arkusze',
            'material_type' => '',
            'package' => '',
            'file_quantity' => 'one',
            'type_of_printing' => '',
            'shape' => '',
            'treatment_special_varnish' => 'none',
            'treatment_special_foil' => 'none',
            'treatment_foil_3d_color' => '',
            'treatment_foil_3dmax_color' => '',
            'corner_type' => '',
            'treatment' => 'lack',
            'treatment_lamination_type' => '',
            'treatment_painting_type' => '',
            'perforation' => '',
            'application_method' => '',
            'resolution_value' => '',
            'sheet_size' => (string) ($sheetSize + 1),
            'cost' => (string) $quantity,
            'width' => '',
            'height' => '',
            'carton_count' => '0',
            'thimble_count' => '0',
            'thimble_radius' => '76',
            'winding_method' => '0',
            'theme_count' => '1',
            'sheet-label-count-value' => '0',
            'sheet-count-value' => '0',
        ];
        foreach ([
            'material_type', 'file_quantity', 'type_of_printing', 'shape', 'treatment_special_varnish',
            'treatment_special_foil', 'treatment_foil_3d_color', 'treatment_foil_3dmax_color',
            'corner_type', 'treatment', 'treatment_lamination_type', 'treatment_painting_type',
            'width', 'height', 'carton_count', 'thimble_count', 'thimble_radius', 'winding_method', 'theme_count',
        ] as $key) {
            if (is_int($parameters[$key] ?? null) || is_string($parameters[$key] ?? null)) {
                $fields[$key] = (string) $parameters[$key];
            }
        }

        // The public calculator uses CL_DOWOLNY while the WebAPI uses CL_ANY.
        if ('CL_ANY' === $fields['shape']) {
            $fields['shape'] = 'CL_DOWOLNY';
        }

        try {
            $session = $this->publicSession();
            for ($attempt = 0; $attempt < 2; ++$attempt) {
                if (null === $session) {
                    return null;
                }
                $form = new FormDataPart($fields);
                $response = $this->http->request('POST', self::PUBLIC_SHEET_ENDPOINT, [
                    'headers' => array_merge($form->getPreparedHeaders()->toArray(), [
                        'Accept' => 'application/json',
                        'X-Requested-With' => 'XMLHttpRequest',
                        'Origin' => 'https://labelexpress.eu',
                        'Referer' => self::PUBLIC_CALCULATOR,
                        'Cookie' => 'cms_sid=' . $session['cookie'],
                        'X-CSRF-Token' => $session['csrf'],
                    ]),
                    'body' => $form->bodyToString(),
                    'timeout' => 3,
                    'max_duration' => 5,
                    'max_redirects' => 0,
                ]);
                $status = $response->getStatusCode();
                $body = $response->getContent(false);
                if (strlen($body) > 131072) {
                    return null;
                }
                $data = json_decode($body, true, 32, \JSON_THROW_ON_ERROR);
                if (is_array($data) && 'csrf_mismatch' === ($data['code'] ?? null) && 0 === $attempt) {
                    $this->cache?->deleteItem(self::SESSION_CACHE_KEY);
                    $session = $this->publicSession();
                    continue;
                }
                if ($status < 200 || $status >= 300) {
                    return null;
                }
                break;
            }
        } catch (\Throwable) {
            return null;
        }

        if (!is_array($data) || true !== ($data['success'] ?? null)) {
            return null;
        }
        $labels = $this->positiveInt($data['sheet_label_count'] ?? null);
        $sheets = $this->positiveInt($data['sheet_count'] ?? null);
        if (null === $labels || null === $sheets || $sheets !== intdiv($quantity - 1, $labels) + 1) {
            return null;
        }

        return ['labels_per_sheet' => $labels, 'sheet_count' => $sheets];
    }

    /** @return array{csrf: string, cookie: string}|null */
    private function publicSession(): ?array
    {
        $item = $this->cache?->getItem(self::SESSION_CACHE_KEY);
        $cached = $item?->isHit() ? $item->get() : null;
        if (is_array($cached) && is_string($cached['csrf'] ?? null) && is_string($cached['cookie'] ?? null)
            && 1 === preg_match('/^[a-zA-Z0-9_-]{16,256}$/D', $cached['csrf'])
            && 1 === preg_match('/^[a-zA-Z0-9,-]{1,256}$/D', $cached['cookie'])) {
            return ['csrf' => $cached['csrf'], 'cookie' => $cached['cookie']];
        }

        $response = $this->http->request('GET', self::PUBLIC_CALCULATOR, [
            'timeout' => 3,
            'max_duration' => 5,
            'max_redirects' => 0,
        ]);
        if (200 !== $response->getStatusCode()) {
            return null;
        }
        $html = $response->getContent(false);
        if (strlen($html) > 2097152) {
            return null;
        }
        $cookie = null;
        foreach ($response->getHeaders(false)['set-cookie'] ?? [] as $header) {
            if (1 === preg_match('/^cms_sid=([a-zA-Z0-9,-]{1,256})(?:;|$)/i', $header, $match)) {
                $cookie = $match[1];
                break;
            }
        }
        $document = new \DOMDocument();
        $previous = libxml_use_internal_errors(true);
        try {
            $loaded = $document->loadHTML($html, \LIBXML_NONET);
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($previous);
        }
        if (!$loaded || null === $cookie) {
            return null;
        }
        $csrf = null;
        foreach ($document->getElementsByTagName('meta') as $meta) {
            if ('csrf-token' === strtolower($meta->getAttribute('name'))) {
                $csrf = $meta->getAttribute('content');
                break;
            }
        }
        if (!is_string($csrf) || 1 !== preg_match('/^[a-zA-Z0-9_-]{16,256}$/D', $csrf)) {
            return null;
        }

        $session = ['csrf' => $csrf, 'cookie' => $cookie];
        if (null !== $item) {
            $item->set($session);
            $item->expiresAfter(1800);
            $this->cache?->save($item);
        }

        return $session;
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
