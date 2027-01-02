<?php

declare(strict_types=1);

namespace App\Tests\Unit\Projet\Application;

use App\Projet\Application\EnregistrerPointHebdo\EnregistrerPointHebdoHandler;
use App\Projet\Application\PointHebdoNouveau\PointHebdoNouveau;
use App\Projet\Application\PointHebdoNouveau\PointHebdoNouveauHandler;
use App\Projet\Domain\Jalon;
use App\Projet\Domain\PointHebdo;
use App\Projet\Domain\PointHebdoInvalide;
use App\Tests\Support\Integration\HorlogeFixe;
use App\Tests\Support\Projet\ChiffresFixes;
use App\Tests\Support\Projet\JalonsEnMemoire;
use App\Tests\Support\Projet\PointsHebdoEnMemoire;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

// US-013 : dérive de date (CA-1, CA-2), confiance reprise (CA-3), hors bornes (CA-4), projet sans jalon (CA-5).
final class PointHebdoJalonHandlerTest extends TestCase
{
    private const string PROJET = '0194f1c2-0001-7000-8000-000000000001';
    private const string JALON = '0194f1c2-0005-7000-8000-000000000001';

    private PointsHebdoEnMemoire $points;
    private \App\Tests\Support\Projet\ProjetsModifiesEnMemoire $modifies;
    private JalonsEnMemoire $jalons;

    protected function setUp(): void
    {
        $this->modifies = new \App\Tests\Support\Projet\ProjetsModifiesEnMemoire();
        $this->points = new PointsHebdoEnMemoire();
        $this->jalons = (new JalonsEnMemoire())->avec(new Jalon(self::JALON, self::PROJET, 'Recette usager', new \DateTimeImmutable('2027-01-15'), null));
    }

    public function testLeJalonPasseDu15Au22JanvierDeriveDe7JoursDepuisLaSemainePrecedente(): void
    {
        $this->enregistrer('2026-12-21', 4);

        $point = $this->enregistrer('2026-12-28', 3, '2027-01-22');

        self::assertNotNull($point->jalon);
        self::assertSame(7, $point->jalon->deriveJours);
        self::assertSame(3, $point->jalon->confiance);
        self::assertEquals(new \DateTimeImmutable('2027-01-22'), $point->jalon->date);
        self::assertSame(self::JALON, $point->jalon->jalonId);
        $jalon = $this->jalons->prochain(self::PROJET, new \DateTimeImmutable('2026-12-28'));
        self::assertEquals([new \DateTimeImmutable('2027-01-22'), new \DateTimeImmutable('2027-01-15')], [$jalon?->datePrevue, $jalon?->datePrecedente]);
    }

    public function testUneDateInchangeeDerive0JourEtNeDeplaceRien(): void
    {
        $this->enregistrer('2026-12-21', 4);

        $point = $this->enregistrer('2026-12-28', 4, '2027-01-15');

        self::assertSame(0, $point->jalon?->deriveJours);
        self::assertNull($this->jalons->prochain(self::PROJET, new \DateTimeImmutable('2026-12-28'))?->datePrecedente);
    }

    public function testSansDateEnvoyeeLeJalonResteOuIlEtait(): void
    {
        self::assertSame(0, $this->enregistrer('2026-12-28', 2)->jalon?->deriveJours);
    }

    public function testLaConfianceDeLaSemainePrecedenteEstPreremplie(): void
    {
        $this->enregistrer('2026-12-21', 3);

        $nouveau = $this->nouveau('2026-12-28');

        self::assertSame(3, $nouveau->confiance);
        self::assertSame(self::JALON, $nouveau->jalon?->id);
    }

    /** @return iterable<string, array{int}> */
    public static function horsBornes(): iterable
    {
        yield 'zéro' => [0];
        yield 'six' => [6];
    }

    #[DataProvider('horsBornes')]
    public function testUneConfianceHorsBornesEstRefuseeEtRienNEstEcrit(int $confiance): void
    {
        try {
            $this->enregistrer('2026-12-28', $confiance);
            self::fail('Refus attendu.');
        } catch (PointHebdoInvalide $erreur) {
            self::assertSame('confianceJalon', $erreur->champ);
        }
        self::assertSame([], $this->points->points);
    }

    public function testAvecUnJalonLaConfianceEstObligatoire(): void
    {
        try {
            $this->enregistrer('2026-12-28', null);
            self::fail('Refus attendu.');
        } catch (PointHebdoInvalide $erreur) {
            self::assertSame('confianceJalon', $erreur->champ);
        }
    }

    public function testUneDateDeJalonIllisibleEstRefuseeSurLeChamp(): void
    {
        try {
            $this->enregistrer('2026-12-28', 3, '22/01/2027');
            self::fail('Refus attendu.');
        } catch (PointHebdoInvalide $erreur) {
            self::assertSame('dateJalon', $erreur->champ);
        }
    }

    public function testUnProjetSansJalonDesactiveLaConfianceEtEnregistreLePointSansElle(): void
    {
        $this->jalons->jalons = [];

        $nouveau = $this->nouveau('2026-12-28');
        self::assertNull($nouveau->jalon);
        self::assertNull($nouveau->confiance);

        $point = $this->enregistrer('2026-12-28', null);
        self::assertNull($point->jalon);
    }

    public function testUneConfianceSansJalonEstRefusee(): void
    {
        $this->jalons->jalons = [];

        $this->expectException(PointHebdoInvalide::class);
        $this->expectExceptionMessage('aucun jalon à venir');

        $this->enregistrer('2026-12-28', 3);
    }

    public function testUnJalonDejaPasseNEstPasLeProchain(): void
    {
        $this->jalons->jalons = [new Jalon(self::JALON, self::PROJET, 'Passé', new \DateTimeImmutable('2026-12-01'), null)];

        self::assertNull($this->nouveau('2026-12-28')->jalon);
    }

    private function nouveau(string $jour): \App\Projet\Application\PointHebdoNouveau\PointHebdoPreRempli
    {
        return (new PointHebdoNouveauHandler($this->points, new ChiffresFixes(), new HorlogeFixe(new \DateTimeImmutable($jour . 'T10:00:00+01:00')), $this->jalons, new \App\Tests\Support\Projet\StatutCalculeDepuisChiffres(new ChiffresFixes()), new \App\Tests\Support\Projet\RisquesEnMemoire()))(new PointHebdoNouveau(self::PROJET));
    }

    private function enregistrer(string $jour, ?int $confiance, ?string $dateJalon = null): PointHebdo
    {
        $commande = PointHebdoHandlersTest::commande(null, $confiance, $dateJalon);

        return (new EnregistrerPointHebdoHandler($this->points, new ChiffresFixes(), new HorlogeFixe(new \DateTimeImmutable($jour . 'T10:00:00+01:00')), $this->jalons, new \App\Tests\Support\Projet\StatutCalculeDepuisChiffres(new ChiffresFixes()), $this->modifies))($commande);
    }
}
