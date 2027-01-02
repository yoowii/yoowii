<?php

declare(strict_types=1);

namespace App\Tests\Yoowii\Sourcing\UI\Http\Admin\Controller;

use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class LabelExpressPublicationAccessTest extends WebTestCase
{
    public function testAnonymousUserCannotPublish(): void
    {
        $client = static::createClient();
        $adminPath = static::getContainer()->getParameter('sylius_admin.path_name');
        self::assertIsString($adminPath);
        $client->request('POST', '/' . trim($adminPath, '/') . '/print-sourcing/labelexpress/mappings/1/publish');

        self::assertResponseRedirects();
        self::assertStringContainsString('login', (string) $client->getResponse()->headers->get('Location'));
    }
}
