<?php

declare(strict_types=1);

namespace App\Yoowii\HappyCms\UI\Admin\Page;

use Adeliom\SyliusEasyCrudPlugin\Admin\Field\CheckboxField;
use Adeliom\SyliusEasyCrudPlugin\Admin\Field\ResourceChoiceField;
use Adeliom\SyliusEasyCrudPlugin\Admin\Field\TabField;
use Adeliom\SyliusHappyCMSPlugin\Admin\Page\PageAdmin as BasePageAdmin;
use App\Yoowii\HappyCms\Infrastructure\Entity\Page\Page;

class PageAdmin extends BasePageAdmin
{
    public static function getSubscribedServices(): array
    {
        return [];
    }

    public static function getName(): string
    {
        return 'sylius_happy_cms_page_admin';
    }

    public static function getEntityFqcn(): string
    {
        return Page::class;
    }

    public function configureFields(string $pageName, ?string $context = null): iterable
    {
        $addedChannel = false;
        foreach (parent::configureFields($pageName, $context) as $field) {
            yield $field;
            if (null === $context && !$addedChannel && $field instanceof TabField) {
                $addedChannel = true;
                yield ResourceChoiceField::new('channel', 'sylius.ui.channel')
                    ->setResourceAlias('sylius.channel')
                    ->setMultiple(false)
                    ->setRequired(true)
                    ->disableAutocomplete()
                    ->onlyOnForms();
                yield CheckboxField::new('yoowiiHomepageComposition', 'Composition de la homepage Yoowii')
                    ->setRequired(false)
                    ->onlyOnForms();
            }
        }
    }
}
