<?php

declare(strict_types=1);

namespace App\Tests\Unit\Statistiques\Application;

use App\Acces\Domain\Role;
use App\Statistiques\Application\ChiffresBu\ChiffreBu;
use App\Statistiques\Application\ChiffresBu\ChiffresBu;
use App\Statistiques\Application\ChiffresBu\ChiffresBuHandler;
use App\Statistiques\Domain\MoisChiffres;
use App\Statistiques\Domain\NiveauCible;
use App\Statistiques\Domain\Periode;
use App\Statistiques\Domain\ProjetCarnet;
use App\Statistiques\Domain\ProjetValorise;
use App\Statistiques\Domain\Quantite;
use App\Tests\Support\Integration\HorlogeFixe;
use App\Tests\Support\Statistiques\ChiffresBuEnMemoire;
use App\Tests\Support\Statistiques\CiblesBuEnMemoire;
use App\Tests\Support\Statistiques\IndicateursStandard;
use App\Tests\Support\Statistiques\MasquageEnMemoire;
use PHPUnit\Framework\TestCase;

// US-020 : chiffres de la BU. L'horloge fixe est le lundi 28/12/2026 : le mois en cours est décembre 2026, la tendance va de juillet à décembre.
final class ChiffresBuHandlerTest extends TestCase
{
    private ChiffresBuEnMemoire $lecture;

    protected function setUp(): void
    {
        $this->lecture = new ChiffresBuEnMemoire();
    }

    public function testCA1LeMoisEnCoursDonneLesHuitChiffresDansLOrdreDeLEcran(): void
    {
        $this->lecture->declarer('2026-12', $this->decembre());

        $chiffres = $this->handler()();

        self::assertSame('2026-12', $chiffres->mois);
        self::assertSame(['tace', 'intercontrat', 'conges', 'ca_produit', 'marge', 'tjm_realise', 'carnet', 'facturation'], array_map(static fn(ChiffreBu $c): string => $c->code, $chiffres->chiffres));
        self::assertSame('82.00', $this->chiffre($chiffres, 'tace')->valeur?->enTexte());
        self::assertSame('15.00', $this->chiffre($chiffres, 'intercontrat')->valeur?->enTexte());
        self::assertSame('9.09', $this->chiffre($chiffres, 'conges')->valeur?->enTexte());
        self::assertSame('260000.00', $this->chiffre($chiffres, 'ca_produit')->valeur?->enTexte());
        self::assertSame('40.00', $this->chiffre($chiffres, 'marge')->valeur?->enTexte());
        self::assertSame('650.00', $this->chiffre($chiffres, 'tjm_realise')->valeur?->enTexte());
        self::assertSame('30000.00', $this->chiffre($chiffres, 'carnet')->valeur?->enTexte());
        self::assertSame('12000.00', $this->chiffre($chiffres, 'facturation')->valeur?->enTexte());
    }

    public function testCA1LaCibleAccompagneLeChiffreQuandElleExiste(): void
    {
        $this->lecture->declarer('2026-12', $this->decembre());

        $chiffres = $this->handler()();

        self::assertSame('85.00', $this->chiffre($chiffres, 'tace')->cibleMin?->enTexte());
        self::assertSame(['240000.00', '320000.00'], [$this->chiffre($chiffres, 'ca_produit')->cibleMin?->enTexte(), $this->chiffre($chiffres, 'ca_produit')->cibleMax?->enTexte()]);
        self::assertNull($this->chiffre($chiffres, 'carnet')->cibleMin);
        self::assertNull($this->chiffre($chiffres, 'carnet')->niveau);
        self::assertSame(NiveauCible::DansLaCible, $this->chiffre($chiffres, 'ca_produit')->niveau);
    }

    public function testLeDetailDUnChiffreDonneSesOperandesEtLEffectifDuMois(): void
    {
        $this->lecture->declarer('2026-12', $this->decembre());

        $chiffres = $this->handler()();

        // Décembre 2026 à date du 28 : 20 jours ouvrés écoulés sur 23 ; (200 disponibles + 20 de congés) ÷ 20 jours = 11 personnes facturables.
        self::assertSame([20, 23, 11], [$chiffres->joursOuvresEcoules, $chiffres->joursOuvresDuMois, $chiffres->effectif]);
        self::assertSame(
            [['Jours facturés', '164.00', 'j'], ['Jours disponibles', '200.00', 'j']],
            array_map(static fn($o): array => [$o->libelle, $o->valeur?->enTexte(), $o->unite], $this->chiffre($chiffres, 'tace')->operandes),
        );
        self::assertSame([['CA produit', '260000.00', 'eur'], ['Coût des jours produits', '156000.00', 'eur']], array_map(static fn($o): array => [$o->libelle, $o->valeur?->enTexte(), $o->unite], $this->chiffre($chiffres, 'marge')->operandes));
    }

    public function testUnChiffreMasqueNeDonneAucunOperande(): void
    {
        $this->lecture->declarer('2026-12', $this->decembre());

        $chiffres = $this->handler(Role::Administrateur)();

        self::assertSame([], $this->chiffre($chiffres, 'marge')->operandes);
        self::assertSame([], $this->chiffre($chiffres, 'ca_produit')->operandes);
    }

    public function testCA2UnTaceDeQuatreVingtsEstSousLaCibleDeQuatreVingtCinq(): void
    {
        $this->lecture->declarer('2026-12', $this->decembre(joursFacturables: '160', disponible: '200'));

        $tace = $this->chiffre($this->handler()(), 'tace');

        self::assertSame('80.00', $tace->valeur?->enTexte());
        self::assertSame(NiveauCible::SousLaCible, $tace->niveau);
    }

    public function testCA3LaTendanceCouvreSixMoisDuPlusAncienAuMoisDemande(): void
    {
        $this->lecture->declarer('2026-12', $this->decembre())->declarer('2026-10', $this->decembre(joursFacturables: '90', disponible: '100', mois: '2026-10'));

        $tace = $this->chiffre($this->handler()(), 'tace');

        self::assertSame(['2026-07', '2026-08', '2026-09', '2026-10', '2026-11', '2026-12'], array_map(static fn($p): string => $p->mois, $tace->tendance));
        self::assertSame([null, null, null, '90.00', null, '82.00'], array_map(static fn($p): ?string => $p->valeur?->enTexte(), $tace->tendance));
        self::assertSame([['2026-07', '2026-08', '2026-09', '2026-10', '2026-11', '2026-12']], $this->lecture->appels);
    }

    public function testCA3LaFormuleEstDonneeEnToutesLettres(): void
    {
        self::assertStringContainsString('jours facturables', $this->chiffre($this->handler()(), 'tace')->formule);
    }

    public function testUnMoisPasseSeDemandeParSonIdentifiant(): void
    {
        $this->lecture->declarer('2026-10', $this->decembre(joursFacturables: '90', disponible: '100', mois: '2026-10'));

        $chiffres = $this->handler()('2026-10');

        self::assertSame('2026-10', $chiffres->mois);
        self::assertSame('90.00', $this->chiffre($chiffres, 'tace')->valeur?->enTexte());
        self::assertSame(['2026-05', '2026-06', '2026-07', '2026-08', '2026-09', '2026-10'], $this->lecture->appels[0]);
    }

    public function testCA5SansImportDeTempsLesChiffresDeTempsNeSontPasDisponibles(): void
    {
        $fraicheur = new \DateTimeImmutable('2026-12-20T06:00:00+01:00');
        $this->lecture->fraicheurs = ['temps' => $fraicheur, 'echeances' => null];

        $chiffres = $this->handler()();

        foreach (['tace', 'ca_produit', 'marge', 'tjm_realise'] as $code) {
            $chiffre = $this->chiffre($chiffres, $code);
            self::assertNull($chiffre->valeur, $code);
            self::assertFalse($chiffre->disponible(), $code);
        }
        self::assertEquals($fraicheur, $this->chiffre($chiffres, 'tace')->fraicheur);
        self::assertNull($this->chiffre($chiffres, 'facturation')->fraicheur);
    }

    public function testSansAucunTempsLeNiveauFaceALaCibleNEstPasJuge(): void
    {
        self::assertNull($this->chiffre($this->handler()(), 'tace')->niveau);
    }

    public function testCoutsMasquesLaMargeLeCaProduitEtLeTjmSortentVidesAvecLeurMotif(): void
    {
        $this->lecture->declarer('2026-12', $this->decembre());

        $chiffres = $this->handler(Role::Administrateur)();

        // Le TJM × ses jours valorisés redonnerait le CA produit masqué : il tombe sous le même masque, opérandes et tendance comprises.
        foreach (['ca_produit', 'marge', 'tjm_realise'] as $code) {
            $chiffre = $this->chiffre($chiffres, $code);
            self::assertNull($chiffre->valeur, $code);
            self::assertSame([], $chiffre->operandes, $code);
            self::assertNull($chiffre->niveau, $code);
            self::assertStringStartsWith('Masqué', (string) $chiffre->masque, $code);
            self::assertSame([null, null, null, null, null, null], array_map(static fn($p): ?Quantite => $p->valeur, $chiffre->tendance), $code);
        }
        self::assertSame('82.00', $this->chiffre($chiffres, 'tace')->valeur?->enTexte(), 'Le TACE ne révèle aucun coût.');
        self::assertNull($this->chiffre($chiffres, 'tace')->masque);
    }

    public function testUnMoisDansLeFuturEstRefuse(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        $this->handler()('2027-01');
    }

    public function testUnMoisMalFormeEstRefuse(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        $this->handler()('12/2026');
    }

    public function testLeMoisEnCoursSeJugeADateEtUnMoisPasseEnEntier(): void
    {
        // Décembre 2026 à date du lundi 28 : 20 jours ouvrés ; novembre en entier : 21.
        $this->handler()();
        $periodes = [Periode::mois(new \DateTimeImmutable('2026-12-01'), new \DateTimeImmutable('2026-12-28')), Periode::mois(new \DateTimeImmutable('2026-11-01'), new \DateTimeImmutable('2026-12-28'))];

        self::assertSame([20, 21], [$periodes[0]->joursOuvres, $periodes[1]->joursOuvres]);
        self::assertSame(['2026-12-28', '2026-11-30'], [$periodes[0]->fin->format('Y-m-d'), $periodes[1]->fin->format('Y-m-d')]);
    }

    // US-051 CA-1 : le 1er du mois, sans temps saisi dans le mois, les tuiles montrent le dernier mois qui en a, jamais « Non disponible » partout.
    public function testLe1erDuMoisSansTempsLesChiffresSontCeuxDuDernierMoisAvecTemps(): void
    {
        $this->lecture->declarer('2026-12', $this->decembre());

        $chiffres = $this->handlerAu('2027-01-01')();

        self::assertSame('2026-12', $chiffres->mois);
        self::assertSame('2027-01', $chiffres->repli);
        self::assertSame('82.00', $this->chiffre($chiffres, 'tace')->valeur?->enTexte());
        self::assertSame('85.00', $this->chiffre($chiffres, 'tace')->cibleMin?->enTexte(), 'Les tuiles gardent leurs cibles.');
        self::assertSame('2026-07', $this->chiffre($chiffres, 'tace')->tendance[0]->mois, 'La tendance se termine au mois présenté.');
    }

    public function testLeRepliCoûteUneSeuleLectureDeChiffresDePlusEtSeulementQuandLeMoisCourantEstSansTemps(): void
    {
        $this->lecture->declarer('2026-12', $this->decembre());
        $this->handlerAu('2027-01-01')();
        self::assertCount(2, $this->lecture->appels);

        $avant = $this->nombreDeLectures();
        $this->lecture->declarer('2027-01', $this->decembre(mois: '2027-01'));
        $courant = $this->handlerAu('2027-01-01')();

        self::assertNull($courant->repli);
        self::assertSame('2027-01', $courant->mois);
        self::assertSame($avant + 1, $this->nombreDeLectures());
    }

    private function nombreDeLectures(): int
    {
        return \count($this->lecture->appels);
    }

    public function testAucunMoisAvecTempsLaValeurResteAbsenteSansRepli(): void
    {
        $chiffres = $this->handlerAu('2027-01-01')();

        self::assertSame('2027-01', $chiffres->mois);
        self::assertNull($chiffres->repli);
        self::assertNull($this->chiffre($chiffres, 'tace')->valeur);
    }

    public function testUnMoisDemandeExplicitementNeSubstituePasUnAutreMois(): void
    {
        $this->lecture->declarer('2026-12', $this->decembre());

        $chiffres = $this->handlerAu('2027-01-01')('2027-01');

        self::assertSame('2027-01', $chiffres->mois);
        self::assertNull($chiffres->repli);
        self::assertNull($this->chiffre($chiffres, 'tace')->valeur);
    }

    private function chiffre(ChiffresBu $chiffres, string $code): ChiffreBu
    {
        foreach ($chiffres->chiffres as $chiffre) {
            if ($code === $chiffre->code) {
                return $chiffre;
            }
        }

        throw new \LogicException($code);
    }

    private function handler(Role $role = Role::Directeur): ChiffresBuHandler
    {
        return new ChiffresBuHandler($this->lecture, CiblesBuEnMemoire::parDefaut(), new MasquageEnMemoire($role), new HorlogeFixe(), IndicateursStandard::registre());
    }

    private function handlerAu(string $jour): ChiffresBuHandler
    {
        return new ChiffresBuHandler($this->lecture, CiblesBuEnMemoire::parDefaut(), new MasquageEnMemoire(Role::Directeur), new HorlogeFixe(new \DateTimeImmutable($jour . 'T10:00:00+01:00')), IndicateursStandard::registre());
    }

    private function decembre(string $joursFacturables = '164', string $disponible = '200', string $mois = '2026-12'): MoisChiffres
    {
        $periode = Periode::mois(new \DateTimeImmutable($mois . '-01'), new \DateTimeImmutable('2026-12-28'));

        // 200 jours disponibles (congés déduits), 20 jours de congés (20 ÷ 220), 170 jours affectés : 30 jours sans affectation.
        return new MoisChiffres(
            $periode,
            Quantite::depuis($joursFacturables),
            Quantite::depuis($disponible),
            Quantite::depuis('20'),
            Quantite::depuis('170'),
            Quantite::depuis('200'),
            10,
            [new ProjetValorise(Quantite::depuis('260000'), Quantite::depuis('400'), Quantite::depuis('400'), Quantite::depuis('156000'))],
            [new ProjetCarnet(Quantite::depuis('100000'), Quantite::depuis('70'), Quantite::depuis('30')), new ProjetCarnet(Quantite::depuis('50000'), Quantite::depuis('10'), null)],
            Quantite::depuis('12000'),
        );
    }
}
