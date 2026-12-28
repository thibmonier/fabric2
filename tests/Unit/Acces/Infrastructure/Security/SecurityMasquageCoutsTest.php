<?php

declare(strict_types=1);

namespace App\Tests\Unit\Acces\Infrastructure\Security;

use App\Acces\Application\UtilisateurCourant;
use App\Acces\Domain\PolitiqueMasquage;
use App\Acces\Domain\Role;
use App\Acces\Domain\Utilisateur;
use App\Acces\Infrastructure\Security\SecurityMasquageCouts;
use PHPUnit\Framework\TestCase;

// Adaptateur du port MasquageCouts : le rôle de la personne connectée alimente la politique ; sans personne, tout est masqué.
final class SecurityMasquageCoutsTest extends TestCase
{
    public function testLeChefDeProjetVoitSurTroisPersonnesEtPasSurDeux(): void
    {
        $masquage = $this->masquage(new Utilisateur('camille-cp', 'Camille', Role::ChefDeProjet));

        self::assertNull($masquage->raison(3));
        self::assertNotNull($masquage->raison(2));
    }

    public function testLeDirecteurVoitSurUnePersonne(): void
    {
        self::assertNull($this->masquage(new Utilisateur('dominique-dp', 'Dominique', Role::Directeur))->raison(1));
    }

    public function testSansPersonneConnecteeToutEstMasque(): void
    {
        self::assertNotNull($this->masquage(null)->raison(9));
    }

    private function masquage(?Utilisateur $utilisateur): SecurityMasquageCouts
    {
        $courant = new class ($utilisateur) implements UtilisateurCourant {
            public function __construct(private readonly ?Utilisateur $utilisateur) {}

            public function obtenir(): ?Utilisateur
            {
                return $this->utilisateur;
            }
        };

        return new SecurityMasquageCouts($courant, new PolitiqueMasquage(3));
    }
}
