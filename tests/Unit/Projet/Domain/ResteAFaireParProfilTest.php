<?php

declare(strict_types=1);

namespace App\Tests\Unit\Projet\Domain;

use App\Projet\Domain\ResteAFaire;
use App\Projet\Domain\ResteAFaireParProfil;
use PHPUnit\Framework\TestCase;

// US-063 / ADR-014 : dernière saisie de chaque couple (lot, profil) ; une saisie par profil remplace la saisie sans profil du lot ; le non ventilé n'est jamais réparti.
final class ResteAFaireParProfilTest extends TestCase
{
    private int $rang = 0;

    public function testLaDerniereSaisieDeChaqueCoupleFaitFoi(): void
    {
        $reste = ResteAFaireParProfil::depuis([
            $this->saisie('l1', 'qa', '30', '2027-01-04'),
            $this->saisie('l1', 'qa', '24', '2027-01-05'),
            $this->saisie('l1', 'ux', '16', '2027-01-05'),
        ]);

        self::assertSame(['qa' => 2400, 'ux' => 1600], $reste->parProfil);
        self::assertSame(0, $reste->nonVentile);
    }

    public function testLOrdreDesSaisiesNImportePas(): void
    {
        $reste = ResteAFaireParProfil::depuis([$this->saisie('l1', 'qa', '24', '2027-01-05'), $this->saisie('l1', 'qa', '30', '2027-01-04')]);

        self::assertSame(['qa' => 2400], $reste->parProfil);
    }

    public function testLesLotsDUnMemeProfilSAdditionnent(): void
    {
        $reste = ResteAFaireParProfil::depuis([$this->saisie('l1', 'qa', '10', '2027-01-04'), $this->saisie('l2', 'qa', '14', '2027-01-04')]);

        self::assertSame(['qa' => 2400], $reste->parProfil);
    }

    public function testUneSaisieParProfilRemplaceLaSaisieSansProfilDuLot(): void
    {
        $reste = ResteAFaireParProfil::depuis([$this->saisie('l1', null, '40', '2027-01-04'), $this->saisie('l1', 'qa', '24', '2027-01-05')]);

        self::assertSame(['qa' => 2400], $reste->parProfil);
        self::assertSame(0, $reste->nonVentile);
    }

    public function testLHistoriqueSansProfilResteNonVentileSansRepartition(): void
    {
        $reste = ResteAFaireParProfil::depuis([$this->saisie('l1', null, '40', '2027-01-04'), $this->saisie('l2', 'qa', '24', '2027-01-05')]);

        self::assertSame(['qa' => 2400], $reste->parProfil);
        self::assertSame(4000, $reste->nonVentile);
    }

    public function testSansAucuneSaisieRienNEstSaisi(): void
    {
        $reste = ResteAFaireParProfil::depuis([]);

        self::assertSame([], $reste->parProfil);
        self::assertSame(0, $reste->nonVentile);
        self::assertFalse($reste->estSaisi());
    }

    public function testUnNonVentileNulNestPasUneSaisieAAfficher(): void
    {
        self::assertFalse(ResteAFaireParProfil::depuis([$this->saisie('l1', null, '0', '2027-01-04')])->aUnNonVentile());
        self::assertTrue(ResteAFaireParProfil::depuis([$this->saisie('l1', null, '0.01', '2027-01-04')])->aUnNonVentile());
    }

    public function testLeTotalEstLaSommeDesProfilsEtDuNonVentile(): void
    {
        $reste = ResteAFaireParProfil::depuis([$this->saisie('l1', null, '40', '2027-01-04'), $this->saisie('l2', 'qa', '24', '2027-01-05'), $this->saisie('l2', 'ux', '16', '2027-01-05')]);

        self::assertSame(8000, $reste->total());
        self::assertTrue($reste->estSaisi());
    }

    private function saisie(string $lot, ?string $profil, string $jours, string $jour): ResteAFaire
    {
        return new ResteAFaire(\sprintf('id-%03d', ++$this->rang), $lot, $profil, $jours, null, 'camille-cp', new \DateTimeImmutable($jour . 'T10:00:00+01:00'));
    }
}
