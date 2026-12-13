<?php

declare(strict_types=1);

namespace App\Tests\Yoowii\HappyCms\Application\Homepage;

use PHPUnit\Framework\TestCase;
use Twig\Environment;
use Twig\Loader\ArrayLoader;
use Twig\Loader\ChainLoader;
use Twig\Loader\FilesystemLoader;
use Twig\Node\Expression\ConstantExpression;
use Twig\Node\Node;
use Twig\Node\PrintNode;
use Twig\Token;
use Twig\TokenParser\AbstractTokenParser;
use Twig\TwigFunction;

final class HomepageFallbackTemplateTest extends TestCase
{
    public function testFallbackRequiresNoCmsFunctionsAndRendersTheOriginalHook(): void
    {
        $twig = $this->twig();
        $twig->addFunction(new TwigFunction('yoowii_homepage_blocks', static fn (): array => []));
        self::assertMatchesRegularExpression('/^HEADER\|\s*legacy-hook\s*\|FOOTER$/', trim($twig->render('homepage/index.html.twig')));
    }

    public function testCmsCompositionExcludesTheOriginalHook(): void
    {
        $twig = $this->twig();
        $twig->addFunction(new TwigFunction('yoowii_homepage_blocks', static fn (): array => ['first', 'second']));
        $twig->addFunction(new TwigFunction('happy_cms_content_block_render', static fn (string $block, bool $preview): string => $preview ? 'DRAFT' : $block));
        $twig->addFunction(new TwigFunction('happy_cms_content_block_assets', static fn (): string => 'assets'));
        $twig->addFunction(new TwigFunction('happy_cms_shared_block_assets', static fn (): string => 'shared-assets'));
        $html = $twig->render('homepage/index.html.twig');
        self::assertStringContainsString('first', $html);
        self::assertStringContainsString('second', $html);
        self::assertStringContainsString('HEADER|', $html);
        self::assertStringContainsString('|FOOTER', $html);
        self::assertStringNotContainsString('legacy-hook', $html);
        self::assertStringNotContainsString('DRAFT', $html);
        self::assertSame(1, substr_count($html, 'shared-assets'));
    }

    private function twig(): Environment
    {
        $root = dirname(__DIR__, 5);
        $twig = new Environment(new ChainLoader([
            new ArrayLoader(['@SyliusShop/shared/layout/base.html.twig' => 'HEADER|{% block content %}{% endblock %}|FOOTER']),
            new FilesystemLoader([$root . '/themes/YoowiiTheme/templates/bundles/SyliusShopBundle', $root . '/templates']),
        ]));
        $twig->addTokenParser(new TestHomepageHookParser());

        return $twig;
    }
}

final class TestHomepageHookParser extends AbstractTokenParser
{
    public function parse(Token $token): Node
    {
        $this->parser->parseExpression();
        $this->parser->getStream()->expect(Token::BLOCK_END_TYPE);

        return new PrintNode(new ConstantExpression('legacy-hook', $token->getLine()), $token->getLine());
    }

    public function getTag(): string
    {
        return 'hook';
    }
}
