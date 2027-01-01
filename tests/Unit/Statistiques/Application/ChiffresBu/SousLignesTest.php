<?php

declare(strict_types=1);

namespace App\Tests\Unit\Statistiques\Application\ChiffresBu;

use App\Acces\Domain\Role;
use App\Statistiques\Application\ChiffresBu\ChiffreBu;
use App\Statistiques\Application\ChiffresBu\ChiffresBuHandler;
use App\Statistiques\Application\ChiffresBu\SousLigne;
use App\Statistiques\Domain\ComplementsMois;
use App\Statistiques\Domain\MoisChiffres;
use App\Statistiques\Domain\Periode;
use App\Statistiques\Domain\Quantite;
use App\Tests\Support\Integration\HorlogeFixe;
use App\Tests\Support\Statistiques\ChiffresBuEnMemoire;
use App\Tests\Support\Statistiques\CiblesBuEnMemoire;
use App\Tests\Support\Statistiques\IndicateursStandard;
use App\Tests\Support\Statistiques\MasquageEnMemoire;
use PHPUnit\Framework\TestCase;

// US-044 : sous-lignes des tuiles « Facturation du mois » et « Intercontrat » (CA-1 à CA-4), niveau application. Horloge fixe : lundi 28/12/2026.
final class SousLignesTest extends TestCase
{
    public function testCA1LaFacturationDitLePrevuDuMoisEtLePourcentageADate(): void
    {
        $sousLigne = $this->sousLigne('facturation', new ComplementsMois(Quantite::depuis('110000'), 3), facture: '87000');

        self::assertSame('110 000 € prévus au mois · 79 % à date', $sousLigne?->texte);
        self::assertSame(['prevuDuMois' => '110000.00', 'pourcentageADate' => '79.09'], $sousLigne->mesures);
    }

    public function testLePourcentageADateVautZeroQuandRienNEstEncoreFactureMaisQueDuPrevuExiste(): void
    {
        $sousLigne = $this->sousLigne('facturation', new ComplementsMois(Quantite::depuis('20000'), 0), facture: null);

        self::assertSame('20 000 € prévus au mois · 0 % à date', $sousLigne?->texte);
    }

    public function testCA3SansEcheancePrevueLaSousLigneLeDitEtNeDitJamaisZeroPourcentADate(): void
    {
        $sousLigne = $this->sousLigne('facturation', new ComplementsMois(null, 3), facture: null);

        self::assertSame('Aucune échéance prévue', $sousLigne?->texte);
        self::assertSame(['prevuDuMois' => null, 'pourcentageADate' => null], $sousLigne->mesures);
        self::assertStringNotContainsString('0 %', $sousLigne->texte);
    }

    public function testCA2LIntercontratCompteLesPersonnesSansMission(): void
    {
        $sousLigne = $this->sousLigne('intercontrat', new ComplementsMois(null, 3));

        self::assertSame('3 personnes sans mission', $sousLigne?->texte);
        self::assertSame(['personnesSansMission' => '3'], $sousLigne->mesures);
    }

    public function testUneSeulePersonneSeDitAuSingulier(): void
    {
        self::assertSame('1 personne sans mission', $this->sousLigne('intercontrat', new ComplementsMois(null, 1))?->texte);
    }

    public function testCA4PersonneNEstSansMissionQuandToutLeMondeEstAffecte(): void
    {
        $sousLigne = $this->sousLigne('intercontrat', new ComplementsMois(null, 0));

        self::assertSame('Personne sans mission', $sousLigne?->texte);
        self::assertSame(['personnesSansMission' => '0'], $sousLigne->mesures);
    }

    public function testSansPersonneFacturableOuSansStaffingImporteAucuneSousLigneNEstInventee(): void
    {
        self::assertNull($this->sousLigne('intercontrat', new ComplementsMois(null, null)));
        self::assertNull($this->sousLigne('intercontrat', new ComplementsMois(null, 3), affectes: null));
    }

    public function testSansComplementsDeLaLectureAucuneSousLigne(): void
    {
        self::assertNull($this->sousLigne('facturation', null));
        self::assertNull($this->sousLigne('intercontrat', null));
    }

    public function testLesAutresIndicateursNOntPasDeSousLigne(): void
    {
        foreach (['tace', 'conges', 'ca_produit', 'marge', 'tjm_realise', 'carnet'] as $code) {
            self::assertNull($this->sousLigne($code, new ComplementsMois(Quantite::depuis('1000'), 2)), $code);
        }
    }

    private function sousLigne(string $code, ?ComplementsMois $complements, ?string $facture = '1000', ?string $affectes = '170'): ?SousLigne
    {
        $lecture = new ChiffresBuEnMemoire();
        $lecture->declarer('2026-12', $this->mois($complements, $facture, $affectes));
        $handler = new ChiffresBuHandler($lecture, CiblesBuEnMemoire::parDefaut(), new MasquageEnMemoire(Role::Directeur), new HorlogeFixe(), IndicateursStandard::registre());
        $chiffre = array_find($handler()->chiffres, static fn(ChiffreBu $c): bool => $c->code === $code) ?? throw new \LogicException($code);

        return $chiffre->sousLigne;
    }

    private function mois(?ComplementsMois $complements, ?string $facture, ?string $affectes): MoisChiffres
    {
        $periode = Periode::mois(new \DateTimeImmutable('2026-12-01'), new \DateTimeImmutable('2026-12-28'));

        return new MoisChiffres(
            $periode,
            Quantite::depuis('164'),
            Quantite::depuis('200'),
            Quantite::depuis('20'),
            null === $affectes ? null : Quantite::depuis($affectes),
            Quantite::depuis('200'),
            10,
            [],
            [],
            null === $facture ? null : Quantite::depuis($facture),
            $complements,
        );
    }
}
