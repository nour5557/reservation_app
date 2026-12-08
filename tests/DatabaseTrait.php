<?php

namespace App\Tests;

use App\DataFixtures\AppFixtures;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

/**
 * Outils communs aux tests qui utilisent la base de données (SQLite, voir .env.test).
 * À utiliser dans une classe qui hérite de KernelTestCase ou WebTestCase.
 */
trait DatabaseTrait
{
    // Supprime puis recrée toutes les tables : chaque test part d'une base vide
    private function resetDatabase(): EntityManagerInterface
    {
        $em = static::getContainer()->get(EntityManagerInterface::class);
        $schemaTool = new SchemaTool($em);
        $metadata = $em->getMetadataFactory()->getAllMetadata();
        $schemaTool->dropSchema($metadata);
        $schemaTool->createSchema($metadata);

        return $em;
    }

    // Charge les données de démonstration (AppFixtures) dans la base de test
    private function loadFixtures(EntityManagerInterface $em): void
    {
        $hasher = static::getContainer()->get(UserPasswordHasherInterface::class);
        (new AppFixtures($hasher))->load($em);
        $em->clear(); // on vide la mémoire de Doctrine pour relire depuis la base
    }
}
