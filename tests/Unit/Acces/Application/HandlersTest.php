<?php

declare(strict_types=1);

namespace App\Tests\Unit\Acces\Application;

use App\Acces\Application\ListerProfilsProposesHandler;
use App\Acces\Application\OuvrirSession;
use App\Acces\Application\OuvrirSessionHandler;
use App\Acces\Domain\ProfilInconnu;
use App\Acces\Domain\Role;
use App\Acces\Domain\Utilisateur;
use App\Acces\Infrastructure\ProfilSimuleIdentityProvider;
use App\Tests\Support\InMemoryUtilisateurRepository;
use PHPUnit\Framework\TestCase;

final class HandlersTest extends TestCase
{
    private Utilisateur $camille;
    private Utilisateur $dominique;
    private InMemoryUtilisateurRepository $utilisateurs;

    protected function setUp(): void
    {
        $this->camille = new Utilisateur('camille-cp', 'Camille', Role::ChefDeProjet);
        $this->dominique = new Utilisateur('dominique-dp', 'Dominique', Role::Directeur);
        $this->utilisateurs = new InMemoryUtilisateurRepository($this->dominique, $this->camille);
    }

    public function testOuvrirUneSessionRetourneLUtilisateurDuProfil(): void
    {
        $handler = new OuvrirSessionHandler(new ProfilSimuleIdentityProvider($this->utilisateurs));

        self::assertSame($this->dominique, $handler(new OuvrirSession('dominique-dp')));
    }

    public function testOuvrirUneSessionRefuseUnProfilInconnu(): void
    {
        $handler = new OuvrirSessionHandler(new ProfilSimuleIdentityProvider($this->utilisateurs));

        $this->expectException(ProfilInconnu::class);

        $handler(new OuvrirSession('inconnu'));
    }

    public function testListerLesProfilsProposes(): void
    {
        $handler = new ListerProfilsProposesHandler($this->utilisateurs);

        self::assertSame([$this->camille, $this->dominique], $handler());
    }

    public function testLesProfilsSontProposesDansLOrdreDeLaMaquetteChefDeProjetDirecteurAdministrateur(): void
    {
        $admin = new Utilisateur('admin', 'Administrateur démo', Role::Administrateur);
        $handler = new ListerProfilsProposesHandler(new InMemoryUtilisateurRepository($admin, $this->dominique, $this->camille));

        self::assertSame([$this->camille, $this->dominique, $admin], $handler());
    }
}
