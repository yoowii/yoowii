<?php

declare(strict_types=1);

namespace App\Tests\Yoowii\HappyCms;

use Adeliom\SyliusHappyCMSPlugin\Event\Block\BlockRender;
use Adeliom\SyliusHappyCMSPlugin\Factory\Block\BlockTypeInterface;
use App\Yoowii\HappyCms\UI\Http\HomepageAssetDeduplicator;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;

final class HeroSliderAssetsTest extends TestCase
{
    public function testSliderAssetsAreDeduplicatedOnOtherCmsPages(): void
    {
        $stack = new RequestStack();
        $request = Request::create('/fr_FR/page');
        $request->attributes->set('_route', 'happy_cms_page');
        $stack->push($request);
        $listener = new HomepageAssetDeduplicator($stack);
        $assets = ['js' => ['/yoowii/hero-slider/hero-slider.js', '/other.js'], 'css' => ['/yoowii/hero-slider/hero-slider.css']];
        $first = new BlockRender($this->createMock(BlockTypeInterface::class), [], $assets);
        $second = new BlockRender($this->createMock(BlockTypeInterface::class), [], $assets);
        $listener->deduplicate($first);
        $listener->deduplicate($second);
        self::assertSame($assets, $first->getAssets());
        self::assertSame(['js' => ['/other.js'], 'css' => []], $second->getAssets());
    }
}
