<?php

declare(strict_types=1);

namespace App\Yoowii\HappyCms\Infrastructure\Doctrine;

use Adeliom\SyliusHappyCMSPlugin\Entity\ContentBlock\ContentBlockInterface;
use Doctrine\ORM\Event\OnFlushEventArgs;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;

/** Prevent Live-created blocks from receiving published data before publication. */
final readonly class LiveDraftSubscriber
{
    public function __construct(private RequestStack $requests)
    {
    }

    public function onFlush(OnFlushEventArgs $event): void
    {
        $request = $this->requests->getMainRequest();
        if (null === $request || !in_array($request->attributes->get('_route'), ['sylius_admin_live_component', 'sylius_shop_live_component', 'sylius_shop_account_live_component'], true) ||
            !is_string($request->attributes->get('_live_component')) ||
            !str_contains(strtolower($request->attributes->get('_live_component')), 'happycms')) {
            return;
        }

        $manager = $event->getObjectManager();
        $unitOfWork = $manager->getUnitOfWork();
        foreach ($unitOfWork->getScheduledEntityInsertions() as $entity) {
            if (!$entity instanceof ContentBlockInterface) {
                continue;
            }
            $entity->setPublishedData(null);
            $entity->setPublishState(null);
            $unitOfWork->recomputeSingleEntityChangeSet($manager->getClassMetadata($entity::class), $entity);
        }

        foreach ($unitOfWork->getScheduledEntityUpdates() as $entity) {
            if (!$entity instanceof ContentBlockInterface) {
                continue;
            }
            $changes = $unitOfWork->getEntityChangeSet($entity);
            foreach (['publishedData', 'publishState', 'publishDate', 'unpublishDate', 'position'] as $field) {
                if (array_key_exists($field, $changes)) {
                    throw new AccessDeniedHttpException('Published content must be changed through publication.');
                }
            }
        }

        foreach ($unitOfWork->getScheduledEntityDeletions() as $entity) {
            if ($entity instanceof ContentBlockInterface) {
                throw new AccessDeniedHttpException('Published content must be removed through publication.');
            }
        }
    }
}
