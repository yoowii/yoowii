<?php

declare(strict_types=1);

namespace App\Tests\Yoowii\Access;

use App\Entity\User\AdminUser;
use App\Yoowii\Access\UI\Form\AdminUserRolesExtension;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Form\Extension\Core\Type\FormType;
use Symfony\Component\Form\Forms;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;

final class AdminUserRolesExtensionTest extends TestCase
{
    public function testManagerCanChangeOnlyYoowiiRolesAndPreservesOtherRoles(): void
    {
        $user = new AdminUser();
        $user->addRole('ROLE_API_ACCESS');
        $user->addRole('ROLE_HAPPY_CMS_CONTENT_BUILDER');
        $form = $this->form(true, $user);
        self::assertSame(['ROLE_HAPPY_CMS_CONTENT_BUILDER'], $form->get('yoowiiRoles')->getData());

        $form->submit(['yoowiiRoles' => ['ROLE_PRINT_PRODUCTION']]);
        self::assertTrue($form->isValid());
        self::assertTrue($user->hasRole('ROLE_PRINT_PRODUCTION'));
        self::assertFalse($user->hasRole('ROLE_HAPPY_CMS_CONTENT_BUILDER'));
        self::assertTrue($user->hasRole('ROLE_API_ACCESS'));
        self::assertTrue($user->hasRole('ROLE_ADMINISTRATION_ACCESS'));
    }

    public function testUnauthorizedUserHasNoFieldAndCannotGrantRole(): void
    {
        $user = new AdminUser();
        $form = $this->form(false, $user);
        self::assertFalse($form->has('yoowiiRoles'));
        $form->submit(['yoowiiRoles' => ['ROLE_PRINT_PRODUCTION']]);
        self::assertFalse($user->hasRole('ROLE_PRINT_PRODUCTION'));
    }

    public function testInvalidChoiceDoesNotChangeExistingRoles(): void
    {
        $user = new AdminUser();
        $user->addRole('ROLE_HAPPY_CMS_CONTENT_BUILDER');
        $form = $this->form(true, $user);
        $form->submit(['yoowiiRoles' => ['ROLE_SUPER_ADMIN']]);
        self::assertFalse($form->isValid());
        self::assertTrue($user->hasRole('ROLE_HAPPY_CMS_CONTENT_BUILDER'));
        self::assertFalse($user->hasRole('ROLE_SUPER_ADMIN'));
    }

    private function form(bool $manager, AdminUser $user): \Symfony\Component\Form\FormInterface
    {
        $authorization = $this->createMock(AuthorizationCheckerInterface::class);
        $authorization->method('isGranted')->willReturnCallback(static fn (string $role): bool =>
            'ROLE_ADMINISTRATION_ACCESS' === $role || ('ROLE_YOOWII_ROLE_MANAGER' === $role && $manager));
        $factory = Forms::createFormFactory();
        $builder = $factory->createBuilder(FormType::class, $user);
        (new AdminUserRolesExtension($authorization))->buildForm($builder, []);

        return $builder->getForm();
    }
}
