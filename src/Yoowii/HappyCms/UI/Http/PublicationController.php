<?php

declare(strict_types=1);

namespace App\Yoowii\HappyCms\UI\Http;

use Adeliom\SyliusEasyCrudPlugin\Enum\ThreeStateStatusEnum;
use App\Yoowii\HappyCms\Application\Publication\PublishDrafts;
use App\Yoowii\HappyCms\Infrastructure\Entity\Page\Page;
use Doctrine\ORM\EntityManagerInterface;
use Sylius\Component\Core\Model\ChannelInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Contracts\Translation\TranslatorInterface;

final class PublicationController extends AbstractController
{
    public function __construct(private readonly EntityManagerInterface $manager, private readonly PublishDrafts $publisher, private readonly TranslatorInterface $translator)
    {
    }

    public function __invoke(Request $request, string $resource, int $id, string $operation): Response
    {
        $this->denyAccessUnlessGranted('ROLE_ADMINISTRATION_ACCESS');
        $this->denyAccessUnlessGranted('ROLE_HAPPY_CMS_CONTENT_BUILDER');
        if ('sylius_happy_cms.page' !== $resource || !in_array($operation, ['publish', 'unpublish'], true)) {
            throw new NotFoundHttpException();
        }
        $page = $this->manager->find(Page::class, $id);
        if (!$page instanceof Page) {
            throw new NotFoundHttpException();
        }
        $params = $request->request->all();
        $token = $params['_token'] ?? null;
        if (!is_string($token) || !$this->isCsrfTokenValid('happy_cms_' . $operation . '_' . $resource . '_' . $id, $token)) {
            throw $this->createAccessDeniedException('Invalid CSRF token.');
        }
        $channel = $page->getChannel();
        if (!$channel instanceof ChannelInterface || !$channel->isEnabled() || !is_string($params['channel'] ?? null) || $channel->getCode() !== $params['channel']) {
            throw new BadRequestHttpException('Invalid page channel.');
        }
        $locales = $params['locales'] ?? null;
        if (!is_array($locales) || [] === $locales || !array_is_list($locales)) {
            throw new BadRequestHttpException('Select valid locales.');
        }
        $allowed = [];
        foreach ($channel->getLocales() as $locale) {
            $allowed[] = $locale->getCode();
        }
        foreach ($locales as $locale) {
            if (!is_string($locale) || !in_array($locale, $allowed, true)) {
                throw new BadRequestHttpException('Invalid locale.');
            }
        }
        if ('publish' === $operation) {
            $page->setPublishState(ThreeStateStatusEnum::PUBLISHED);
            $this->publisher->publish($page, array_values(array_unique($locales)));
        } else {
            $page->setPublishState(ThreeStateStatusEnum::UNPUBLISHED);
            $this->manager->flush();
        }
        $this->addFlash('success', $this->translator->trans('publish' === $operation ? 'yoowii_happy_cms.published' : 'yoowii_happy_cms.unpublished'));

        return $this->redirectToRoute('sylius_happy_cms_admin_page_builder', ['resource' => $resource, 'id' => $id, 'locale' => $locales[0]]);
    }
}
