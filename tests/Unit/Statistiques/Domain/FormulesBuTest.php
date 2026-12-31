<?php

declare(strict_types=1);

namespace App\Tests\Unit\Statistiques\Domain;

use App\Statistiques\Domain\CaProduit;
use App\Statistiques\Domain\CarnetCommandes;
use App\Statistiques\Domain\MargeBu;
use App\Statistiques\Domain\NiveauCible;
use App\Statistiques\Domain\Quantite;
use App\Statistiques\Domain\Tace;
use App\Statistiques\Domain\TjmRealise;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

// US-020 : formules des chiffres de la BU (ADR-009). Valeur absente = null, jamais zéro.
final class FormulesBuTest extends TestCase
{
    public function testLeTaceEstLeFacturableSurLeDisponibleCongesExclus(): void
    {
        self::assertSame('80.00', Tace::calculer(Quantite::depuis('160'), Quantite::depuis('200'))?->enTexte());
        self::assertSame('77.78', Tace::calculer(Quantite::depuis('14'), Quantite::depuis('18'))?->enTexte());
    }

    public function testSansJourDisponibleLeTaceNEstPasCalcule(): void
    {
        self::assertNull(Tace::calculer(Quantite::depuis('10'), Quantite::zero()));
    }

    public function testLeCaProduitDUnProjetEstLeContratProrataDesJoursFacturesSurLeBudget(): void
    {
        // 120 000 € pour 200 jours : 600 €/jour, 30 jours produits dans le mois = 18 000 €.
        self::assertSame('18000.00', CaProduit::deProjet(Quantite::depuis('120000'), Quantite::depuis('200'), Quantite::depuis('30'))?->enTexte());
    }

    public function testSansBudgetLeCaProduitDUnProjetNEstPasCalcule(): void
    {
        self::assertNull(CaProduit::deProjet(Quantite::depuis('120000'), Quantite::zero(), Quantite::depuis('30')));
    }

    public function testLeCaProduitDeLaBuAdditionneLesProjetsCalculables(): void
    {
        self::assertSame('25000.50', CaProduit::total([Quantite::depuis('18000'), null, Quantite::depuis('7000.50')])?->enTexte());
        self::assertNull(CaProduit::total([null, null]));
        self::assertNull(CaProduit::total([]));
    }

    public function testLeTjmRealiseEstLeCaProduitSurLesJoursValorises(): void
    {
        self::assertSame('600.00', TjmRealise::calculer(Quantite::depuis('18000'), Quantite::depuis('30'))?->enTexte());
        self::assertNull(TjmRealise::calculer(Quantite::depuis('18000'), Quantite::zero()));
        self::assertNull(TjmRealise::calculer(null, Quantite::depuis('30')));
    }

    public function testLeCarnetEstLeContratFoisUnMoinsLAvancement(): void
    {
        // Avancement 40 / (40 + 60) : il reste 60 % de 100 000 €.
        self::assertSame('60000.00', CarnetCommandes::deProjet(Quantite::depuis('100000'), Quantite::depuis('40'), Quantite::depuis('60'))?->enTexte());
    }

    public function testUnProjetSansResteAFaireSaisiNEntrePasDansLeCarnet(): void
    {
        self::assertNull(CarnetCommandes::deProjet(Quantite::depuis('100000'), Quantite::depuis('40'), null));
    }

    public function testUnProjetSansRienAFaireNiConsommeEstEntierementAuCarnet(): void
    {
        self::assertSame('100000.00', CarnetCommandes::deProjet(Quantite::depuis('100000'), Quantite::zero(), Quantite::zero())?->enTexte());
    }

    public function testLeCarnetDeLaBuAdditionneLesProjetsCalculables(): void
    {
        self::assertSame('90000.00', CarnetCommandes::total([Quantite::depuis('60000'), null, Quantite::depuis('30000')])?->enTexte());
        self::assertNull(CarnetCommandes::total([null]));
    }

    public function testLaMargeDeLaBuEstLeCaMoinsLeCoutSurLeCa(): void
    {
        self::assertSame('35.00', MargeBu::pourcentage(Quantite::depuis('20000'), Quantite::depuis('13000'))?->enTexte());
        self::assertSame('-10.00', MargeBu::pourcentage(Quantite::depuis('20000'), Quantite::depuis('22000'))?->enTexte());
    }

    public function testSansCaOuSansCoutLaMargeNEstPasCalculee(): void
    {
        self::assertNull(MargeBu::pourcentage(null, Quantite::depuis('1')));
        self::assertNull(MargeBu::pourcentage(Quantite::depuis('1'), null));
        self::assertNull(MargeBu::pourcentage(Quantite::zero(), Quantite::depuis('1')));
    }

    /** @return iterable<string, array{string, ?string, ?string, ?NiveauCible}> */
    public static function niveaux(): iterable
    {
        yield 'sous la cible' => ['80', '85', null, NiveauCible::SousLaCible];
        yield 'à la cible' => ['85', '85', null, NiveauCible::DansLaCible];
        yield 'au-dessus d\'un minimum seul' => ['92', '85', null, NiveauCible::DansLaCible];
        yield 'sous la fourchette' => ['229000', '240000', '320000', NiveauCible::SousLaCible];
        yield 'dans la fourchette' => ['300000', '240000', '320000', NiveauCible::DansLaCible];
        yield 'au-dessus de la fourchette' => ['330000', '240000', '320000', NiveauCible::AuDessus];
        yield 'sans cible' => ['80', null, null, null];
    }

    #[DataProvider('niveaux')]
    public function testLeNiveauSeJugeFaceALaCible(string $valeur, ?string $min, ?string $max, ?NiveauCible $attendu): void
    {
        $niveau = NiveauCible::evaluer(Quantite::depuis($valeur), null === $min ? null : Quantite::depuis($min), null === $max ? null : Quantite::depuis($max));

        self::assertSame($attendu, $niveau);
    }

    public function testLeNiveauSeDitEnToutesLettres(): void
    {
        self::assertSame('Sous la cible', NiveauCible::SousLaCible->libelle());
        self::assertSame('Dans la cible', NiveauCible::DansLaCible->libelle());
        self::assertSame('Au-dessus de la cible', NiveauCible::AuDessus->libelle());
    }
}
