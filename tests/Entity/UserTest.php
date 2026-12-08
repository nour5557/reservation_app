<?php

namespace App\Tests\Entity;

use App\Entity\User;
use PHPUnit\Framework\TestCase;

// Test unitaire simple (sans base de données) sur les rôles d'un utilisateur
class UserTest extends TestCase
{
    public function testRoleUserEstToujoursPresent(): void
    {
        $user = new User();
        $this->assertSame(['ROLE_USER'], $user->getRoles());
    }

    public function testAdminGardeAussiRoleUser(): void
    {
        $user = (new User())->setRoles(['ROLE_ADMIN']);
        $this->assertSame(['ROLE_ADMIN', 'ROLE_USER'], $user->getRoles());
    }
}
