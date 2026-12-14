<?php

declare(strict_types=1);

namespace App\Yoowii\Access\UI\Form;

use Sylius\Bundle\AdminBundle\Form\Type\AdminUserType;
use Sylius\Component\Core\Model\AdminUserInterface;
use Symfony\Component\Form\AbstractTypeExtension;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Form\FormEvent;
use Symfony\Component\Form\FormEvents;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;

final class AdminUserRolesExtension extends AbstractTypeExtension
{
    private const MANAGED_ROLES = [
        'Gestion des contenus Happy CMS' => 'ROLE_HAPPY_CMS_CONTENT_BUILDER',
        'Production et suivi Print' => 'ROLE_PRINT_PRODUCTION',
    ];

    public function __construct(private readonly AuthorizationCheckerInterface $authorizationChecker)
    {
    }

    public static function getExtendedTypes(): iterable
    {
        return [AdminUserType::class];
    }

    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        if (!$this->authorizationChecker->isGranted('ROLE_ADMINISTRATION_ACCESS') ||
            !$this->authorizationChecker->isGranted('ROLE_YOOWII_ROLE_MANAGER')) {
            return;
        }

        $builder->add('yoowiiRoles', ChoiceType::class, [
            'label' => 'Permissions Yoowii',
            'choices' => self::MANAGED_ROLES,
            'multiple' => true,
            'expanded' => true,
            'mapped' => false,
            'required' => false,
        ]);

        $builder->addEventListener(FormEvents::POST_SET_DATA, static function (FormEvent $event): void {
            $user = $event->getData();
            if ($user instanceof AdminUserInterface) {
                $event->getForm()->get('yoowiiRoles')->setData(array_values(array_intersect($user->getRoles(), self::MANAGED_ROLES)));
            }
        });

        $builder->addEventListener(FormEvents::POST_SUBMIT, static function (FormEvent $event): void {
            $form = $event->getForm();
            $user = $event->getData();
            if (!$form->isValid() || !$user instanceof AdminUserInterface) {
                return;
            }

            $selected = $form->get('yoowiiRoles')->getData();
            if (!is_array($selected)) {
                return;
            }

            foreach (self::MANAGED_ROLES as $role) {
                if (in_array($role, $selected, true)) {
                    $user->addRole($role);
                } else {
                    $user->removeRole($role);
                }
            }
        }, -1024);
    }
}
