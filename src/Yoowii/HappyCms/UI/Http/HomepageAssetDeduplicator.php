<?php

declare(strict_types=1);

namespace App\Yoowii\HappyCms\UI\Http;

use Adeliom\SyliusHappyCMSPlugin\Event\Block\BlockRender;
use Symfony\Component\HttpFoundation\RequestStack;

/** Deduplicates homepage assets and slider assets on CMS pages for each request. */
final readonly class HomepageAssetDeduplicator
{
    public function __construct(private RequestStack $requests)
    {
    }

    public function deduplicate(BlockRender $event): void
    {
        $request = $this->requests->getMainRequest();
        if (null === $request) {
            return;
        }
        $seen = $request->attributes->get('_yoowii_homepage_assets', []);
        if (!is_array($seen)) {
            $seen = [];
        }
        $assets = $event->getAssets();
        foreach ($assets as $kind => $items) {
            if (!is_array($items)) {
                continue;
            }
            $unique = [];
            foreach ($items as $item) {
                if ('sylius_shop_homepage' !== $request->attributes->get('_route') && (!is_string($item) || !str_starts_with($item, '/yoowii/hero-slider/'))) {
                    $unique[] = $item;

                    continue;
                }
                $key = $kind . ':' . serialize($item);
                if (!isset($seen[$key])) {
                    $seen[$key] = true;
                    $unique[] = $item;
                }
            }
            $assets[$kind] = $unique;
        }
        $request->attributes->set('_yoowii_homepage_assets', $seen);
        $event->setAssets($assets);
    }
}
