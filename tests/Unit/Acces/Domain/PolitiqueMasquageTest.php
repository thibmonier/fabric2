<?php

declare(strict_types=1);

namespace App\Tests\Unit\Acces\Domain;

use App\Acces\Domain\PolitiqueMasquage;
use App\Acces\Domain\Role;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

// NFR-012 (US-008 CA-3, CA-4) : un coût ou une marge qui révélerait le coût d'une personne est masqué pour le chef de projet. 100 % couverte.
final class PolitiqueMasquageTest extends TestCase
{
    /** @return iterable<string, array{?Role, int, bool}> rôle, personnes dans le consommé, masqué ? */
    public static function cas(): iterable
    {
        yield 'CP, 6 personnes' => [Role::ChefDeProjet, 6, false];
        yield 'CP, 3 personnes (le seuil)' => [Role::ChefDeProjet, 3, false];
        yield 'CP, 2 personnes' => [Role::ChefDeProjet, 2, true];
        yield 'CP, 1 personne' => [Role::ChefDeProjet, 1, true];
        yield 'CP, aucune personne' => [Role::ChefDeProjet, 0, true];
        yield 'DP voit tout, même à 2 personnes' => [Role::Directeur, 2, false];
        yield 'DP voit tout, même à 1 personne' => [Role::Directeur, 1, false];
        yield 'administrateur : jamais de coût' => [Role::Administrateur, 6, true];
        yield 'sans session : refus par défaut' => [null, 6, true];
    }

    #[DataProvider('cas')]
    public function testLaPolitiqueMasqueSelonLeRoleEtLeNombreDePersonnes(?Role $role, int $personnes, bool $masque): void
    {
        $masquage = (new PolitiqueMasquage(3))->evaluer($role, $personnes);

        self::assertSame($masque, $masquage->estMasque());
        self::assertSame($masque, null !== $masquage->raison);
    }

    public function testLaRaisonDuMasquageEstDiteEnToutesLettresAvecLeSeuil(): void
    {
        $raison = (new PolitiqueMasquage(3))->evaluer(Role::ChefDeProjet, 2)->raison;

        self::assertSame('Masqué : moins de 3 personnes dans le consommé, le coût révélerait celui d\'une personne.', $raison);
    }

    public function testLaRaisonPourUnProfilSansDroitDeCoutEstDifferente(): void
    {
        self::assertSame('Masqué : les coûts sont réservés au directeur de projets.', (new PolitiqueMasquage(3))->evaluer(Role::Administrateur, 9)->raison);
    }

    public function testSansSessionLaRaisonEstCelleDesProfilsSansDroitDeCout(): void
    {
        self::assertSame('Masqué : les coûts sont réservés au directeur de projets.', (new PolitiqueMasquage(3))->evaluer(null, 9)->raison);
    }

    public function testLeSeuilEstParametrable(): void
    {
        self::assertFalse((new PolitiqueMasquage(5))->evaluer(Role::ChefDeProjet, 5)->estMasque());
        self::assertTrue((new PolitiqueMasquage(5))->evaluer(Role::ChefDeProjet, 4)->estMasque());
    }

    public function testUnSeuilInferieurAUnEstRefuse(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        new PolitiqueMasquage(0);
    }
}
