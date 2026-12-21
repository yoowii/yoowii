<?php

declare(strict_types=1);

namespace App\Tests\Yoowii\HappyCms;

use App\Yoowii\HappyCms\UI\Security\PreviewRequestMatcher;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Request;

final class PreviewRequestMatcherTest extends TestCase
{
    public function testPreviewFirewallIsScopedToThePocAndExplicitPreviewFlag(): void
    {
        $request = Request::create('/fr_FR/page?happy_cms_preview=1');
        self::assertTrue((new PreviewRequestMatcher('happy_poc'))->matches($request));
        self::assertTrue((new PreviewRequestMatcher('happy_integration'))->matches($request));
        self::assertTrue((new PreviewRequestMatcher('preprod'))->matches($request));
        self::assertTrue((new PreviewRequestMatcher('prod_cms'))->matches($request));
        self::assertFalse((new PreviewRequestMatcher('prod'))->matches($request));
        self::assertFalse((new PreviewRequestMatcher('happy_poc'))->matches(Request::create('/fr_FR/page')));
    }
}
