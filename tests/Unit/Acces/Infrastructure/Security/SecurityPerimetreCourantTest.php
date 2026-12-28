<?php

declare(strict_types=1);

namespace App\Tests\Unit\Acces\Infrastructure\Security;

use App\Acces\Application\UtilisateurCourant;
use App\Acces\Domain\Role;
use App\Acces\Domain\Utilisateur;
use App\Acces\Infrastructure\Security\SecurityPerimetreCourant;
use PHPUnit\Framework\TestCase;

final class SecurityPerimetreCourantTest extends TestCase
{
    public function testLePerimetreEstCeluiDeLaPersonneConnectee(): void
    {
        $perimetre = $this->perimetre(new Utilisateur('camille-cp', 'Camille', Role::ChefDeProjet));

        self::assertSame('camille-cp', $perimetre->chefProjetCode());
    }

    public function testSansPersonneConnecteeLePerimetreEstVide(): void
    {
        self::assertTrue($this->perimetre(null)->estVide());
    }

    private function perimetre(?Utilisateur $utilisateur): \App\Shared\Domain\PerimetreProjets
    {
        $courant = new class ($utilisateur) implements UtilisateurCourant {
            public function __construct(private readonly ?Utilisateur $utilisateur) {}

            public function obtenir(): ?Utilisateur
            {
                return $this->utilisateur;
            }
        };

        return (new SecurityPerimetreCourant($courant))->obtenir();
    }
}
