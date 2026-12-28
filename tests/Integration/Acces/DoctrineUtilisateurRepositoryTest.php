<?php

declare(strict_types=1);

namespace App\Tests\Integration\Acces;

use App\Acces\Domain\Role;
use App\Acces\Domain\UtilisateurRepository;
use App\Acces\Infrastructure\Fixtures\UtilisateurFactory;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Zenstruck\Foundry\Test\Factories;
use Zenstruck\Foundry\Test\ResetDatabase;

final class DoctrineUtilisateurRepositoryTest extends KernelTestCase
{
    use Factories;
    use ResetDatabase;

    private UtilisateurRepository $repository;

    protected function setUp(): void
    {
        $repository = self::getContainer()->get('test.' . UtilisateurRepository::class);
        self::assertInstanceOf(UtilisateurRepository::class, $repository);
        $this->repository = $repository;
    }

    public function testRetrouveUnUtilisateurParSonCode(): void
    {
        UtilisateurFactory::createOne(['code' => 'camille-cp', 'nom' => 'Camille', 'role' => Role::ChefDeProjet]);

        $utilisateur = $this->repository->parCode('camille-cp');

        self::assertNotNull($utilisateur);
        self::assertSame('Camille', $utilisateur->nom);
        self::assertSame(Role::ChefDeProjet, $utilisateur->role);
    }

    public function testUnCodeInconnuNeRetourneRien(): void
    {
        self::assertNull($this->repository->parCode('inconnu'));
    }

    public function testListeTousLesUtilisateursTriesParCode(): void
    {
        UtilisateurFactory::createOne(['code' => 'b-dp', 'role' => Role::Directeur]);
        UtilisateurFactory::createOne(['code' => 'a-cp', 'role' => Role::ChefDeProjet]);

        $codes = array_map(static fn($u) => $u->code, $this->repository->tous());

        self::assertSame(['a-cp', 'b-dp'], $codes);
    }
}
