<?php

declare(strict_types=1);

namespace App\Tests\Unit\Projet\Domain;

use App\Projet\Domain\AffectationSemaine;
use App\Projet\Domain\ConfrontationParProfil;
use App\Projet\Domain\NatureAffectation;
use App\Projet\Domain\ResteAFaire;
use App\Projet\Domain\ResteAFaireParProfil;
use PHPUnit\Framework\TestCase;

// US-063 / ADR-014 : EcartStaffing et FinResultante appliquées par profil puis pour le projet (CA-2 à CA-5).
final class ConfrontationParProfilTest extends TestCase
{
    public function testLEcartEstCalculeProfilParProfil(): void
    {
        $confrontation = ConfrontationParProfil::calculer(
            $this->reste(['dev_back' => '62', 'qa' => '24']),
            [...$this->affecter('dev_back', '2027-01-04', '40', NatureAffectation::Ferme), ...$this->affecter('dev_back', '2027-01-11', '10', NatureAffectation::Provisoire), ...$this->affecter('qa', '2027-01-04', '24', NatureAffectation::Ferme)],
        );

        $devBack = $confrontation->ligne('dev_back');
        self::assertNotNull($devBack?->ecart);
        self::assertSame(['62.00', '22.00', '12.00'], [$devBack->ecart->resteAFaireTexte(), $devBack->ecart->ecartFermeTexte(), $devBack->ecart->ecartAvecProvisoireTexte()]);
        self::assertFalse($devBack->ecart->estCouvert());
        self::assertSame('12.00', $devBack->fin?->manqueTexte());
        self::assertTrue($confrontation->ligne('qa')?->fin?->estCouverte());
        self::assertSame('2027-01-04', $confrontation->ligne('qa')->fin->semaine?->format('Y-m-d'));
    }

    public function testLeCumulExactEstCouvertLaSemaineOuIlEstAtteint(): void
    {
        $confrontation = ConfrontationParProfil::calculer($this->reste(['qa' => '10']), [...$this->affecter('qa', '2027-01-04', '5', NatureAffectation::Ferme), ...$this->affecter('qa', '2027-01-11', '5', NatureAffectation::Ferme)]);

        self::assertSame('2027-01-11', $confrontation->ligne('qa')?->fin?->semaine?->format('Y-m-d'));
        self::assertTrue($confrontation->ligne('qa')?->ecart?->estCouvert() ?? false);
    }

    public function testJusteInsuffisantResteNonCouvert(): void
    {
        $confrontation = ConfrontationParProfil::calculer($this->reste(['qa' => '10.01']), $this->affecter('qa', '2027-01-04', '10', NatureAffectation::Ferme));

        self::assertFalse($confrontation->ligne('qa')?->ecart?->estCouvert());
        self::assertSame('0.01', $confrontation->ligne('qa')->fin?->manqueTexte());
    }

    public function testUnProfilAffecteSansResteAFaireNAPasDEcartNiDeZero(): void
    {
        $confrontation = ConfrontationParProfil::calculer($this->reste(['qa' => '10']), [...$this->affecter('qa', '2027-01-04', '10', NatureAffectation::Ferme), ...$this->affecter('ux', '2027-01-04', '5', NatureAffectation::Ferme)]);

        $ux = $confrontation->ligne('ux');
        self::assertNotNull($ux);
        self::assertNull($ux->reste);
        self::assertNull($ux->ecart);
        self::assertNull($ux->fin);
        self::assertSame(500, $ux->ferme);
    }

    public function testLeTotalDuProjetNInclutPasUnProfilSansResteAFaire(): void
    {
        $confrontation = ConfrontationParProfil::calculer($this->reste(['qa' => '10']), [...$this->affecter('qa', '2027-01-04', '6', NatureAffectation::Ferme), ...$this->affecter('ux', '2027-01-04', '50', NatureAffectation::Ferme)]);

        self::assertSame(['10.00', '4.00'], [$confrontation->total?->ecart?->resteAFaireTexte(), $confrontation->total?->ecart?->ecartFermeTexte()]);
    }

    public function testUnProfilAvecResteAFaireSansAffectationEstNonCouvertDeToutSonReste(): void
    {
        $confrontation = ConfrontationParProfil::calculer($this->reste(['architecte' => '7']), []);

        self::assertSame('7.00', $confrontation->ligne('architecte')?->fin?->manqueTexte());
        self::assertNull($confrontation->ligne('architecte')->fin->semaine);
    }

    public function testLeNonVentileEstUneLigneAPartQuAucunProfilNeRecoit(): void
    {
        $reste = ResteAFaireParProfil::depuis([$this->saisie('l1', null, '40'), $this->saisie('l2', 'qa', '10')]);
        $confrontation = ConfrontationParProfil::calculer($reste, $this->affecter('qa', '2027-01-04', '10', NatureAffectation::Ferme));

        self::assertSame(4000, $confrontation->nonVentile);
        self::assertSame(1000, $confrontation->ligne('qa')?->reste);
        self::assertSame(['50.00', '40.00'], [$confrontation->total?->ecart?->resteAFaireTexte(), $confrontation->total?->ecart?->ecartFermeTexte()]);
    }

    public function testSeulLeNonVentileConfronteTousLesJoursAffectesAuTotal(): void
    {
        $reste = ResteAFaireParProfil::depuis([$this->saisie('l1', null, '40')]);
        $confrontation = ConfrontationParProfil::calculer($reste, [...$this->affecter('qa', '2027-01-04', '10', NatureAffectation::Ferme), ...$this->affecter('ux', '2027-01-04', '5', NatureAffectation::Provisoire)]);

        self::assertSame([], $confrontation->lignesAvecResteAFaire());
        self::assertSame(['40.00', '30.00', '25.00'], [$confrontation->total?->ecart?->resteAFaireTexte(), $confrontation->total?->ecart?->ecartFermeTexte(), $confrontation->total?->ecart?->ecartAvecProvisoireTexte()]);
    }

    public function testSansAucunResteAFaireIlNYAPasDeTotal(): void
    {
        $confrontation = ConfrontationParProfil::calculer(ResteAFaireParProfil::depuis([]), $this->affecter('qa', '2027-01-04', '10', NatureAffectation::Ferme));

        self::assertNull($confrontation->total);
        self::assertSame(0, $confrontation->nonVentile);
        self::assertCount(1, $confrontation->lignes);
    }

    public function testUneAffectationSansProfilFormeUneLigneSansProfil(): void
    {
        $confrontation = ConfrontationParProfil::calculer($this->reste(['qa' => '10']), $this->affecter(null, '2027-01-04', '3', NatureAffectation::Ferme));

        self::assertSame([null, 300], [$confrontation->ligne(null)?->profil, $confrontation->ligne(null)?->ferme]);
    }

    public function testLesLignesSontTrieesParProfilEtSansProfilEnDernier(): void
    {
        $confrontation = ConfrontationParProfil::calculer($this->reste(['ux' => '1', 'dev' => '1']), $this->affecter(null, '2027-01-04', '3', NatureAffectation::Ferme));

        self::assertSame(['dev', 'ux', null], array_map(static fn($l): ?string => $l->profil, $confrontation->lignes));
    }

    /** @param array<string, string> $parProfil */
    private function reste(array $parProfil): ResteAFaireParProfil
    {
        $saisies = [];
        foreach ($parProfil as $profil => $jours) {
            $saisies[] = $this->saisie('l-' . $profil, $profil, $jours);
        }

        return ResteAFaireParProfil::depuis($saisies);
    }

    private function saisie(string $lot, ?string $profil, string $jours): ResteAFaire
    {
        return new ResteAFaire('id-' . $lot . $profil, $lot, $profil, $jours, null, 'camille-cp', new \DateTimeImmutable('2027-01-04T10:00:00+01:00'));
    }

    /** @return list<AffectationSemaine> */
    private function affecter(?string $profil, string $lundi, string $jours, NatureAffectation $nature): array
    {
        return [new AffectationSemaine('p1', 'c-' . $profil, 'Nom', $profil, new \DateTimeImmutable($lundi), $jours, $nature)];
    }
}
