<?php

declare(strict_types=1);

namespace App\Yoowii\HappyCms\UI\Security;

use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestMatcherInterface;

final readonly class PreviewRequestMatcher implements RequestMatcherInterface
{
    public function __construct(private string $environment)
    {
    }

    public function matches(Request $request): bool
    {
        return in_array($this->environment, ['happy_poc', 'happy_integration', 'preprod', 'prod_cms'], true) && '1' === $request->query->get('happy_cms_preview');
    }
}
