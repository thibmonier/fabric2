<?php

declare(strict_types=1);

namespace App\Tests\Unit\Statistiques\Application;

use App\Acces\Domain\Role;
use App\Statistiques\Application\ConsulterFinance\ColonneFinance;
use App\Statistiques\Application\ConsulterFinance\ConsulterFinance;
use App\Statistiques\Application\ConsulterFinance\ConsulterFinanceHandler;
use App\Statistiques\Application\ConsulterFinance\Finance;
use App\Statistiques\Application\ConsulterFinance\LigneFinance;
use App\Statistiques\Domain\DonneesFinance;
use App\Statistiques\Domain\EcheanceAEmettre;
use App\Statistiques\Domain\FacturesAEmettre;
use App\Statistiques\Domain\FiltresFinance;
use App\Statistiques\Domain\MoisFinance;
use App\Statistiques\Domain\MontantClient;
use App\Statistiques\Domain\NiveauCible;
use App\Statistiques\Domain\Periode;
use App\Statistiques\Domain\PeriodeFinance;
use App\Statistiques\Domain\ProjetFinance;
use App\Statistiques\Domain\ProjetValorise;
use App\Statistiques\Domain\Quantite;
use App\Statistiques\Domain\RetardFacturation;
use App\Statistiques\Domain\SanteProjet;
use App\Statistiques\Domain\Somme;
use App\Statistiques\Domain\StatutMargeFinance;
use App\Tests\Support\Integration\HorlogeFixe;
use App\Tests\Support\Statistiques\CiblesBuEnMemoire;
use App\Tests\Support\Statistiques\FinanceEnMemoire;
use App\Tests\Support\Statistiques\MasquageEnMemoire;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

// US-048 : requête ConsulterFinance (CA-1, CA-3, CA-4, CA-5). Horloge fixe : lundi 28/12/2026. Trois projets :
// A (marge vendue 40 %, à terminaison 39 %, perd 1 000 €), B (50 % → 28 %, perd 11 000 €), C (40 % → 60 %, ne perd rien).
final class ConsulterFinanceHandlerTest extends TestCase
{
    public function testCA1LesTuilesDisentLeCaDuMoisFaceALaCibleLaMargeLeCarnetLeProduitEtLeRetard(): void
    {
        $finance = $this->consulter();

        self::assertSame('32500.00', $finance->caProduit?->enTexte());
        self::assertSame(NiveauCible::SousLaCible, $finance->niveauCa);
        self::assertSame(['240000.00', '320000.00'], [$finance->cibleMin?->enTexte(), $finance->cibleMax?->enTexte()]);
        self::assertSame(['43.91', '42.17'], [$finance->margeATerminaison?->enTexte(), $finance->margeVendue?->enTexte()]);
        self::assertSame(['183333.33', '340.00'], [$finance->carnet?->enTexte(), $finance->joursSignes?->enTexte()]);
        self::assertSame(['2500.00', '2000.00'], [$finance->resteAFacturer?->enTexte(), $finance->avance?->enTexte()]);
        self::assertSame(1, $finance->retard->echeances);
    }

    public function testLeNiveauFaceALaCibleNeJugeQueLEntiereSansFiltreClientNiType(): void
    {
        $finance = $this->consulter(new ConsulterFinance(new FiltresFinance(PeriodeFinance::DouzeMois, '0198f6f2-8d6c-7a6b-9c5e-1f2a3b4c5d6e', null)));

        self::assertNotNull($finance->caProduit);
        self::assertNull($finance->niveauCa, 'La cible vise la BU entière, pas un client.');
    }

    public function testCA2LesMoisDuGraphiqueSontCeuxDeLaLectureEtUnMoisSansTempsResteAbsent(): void
    {
        $finance = $this->consulter();

        self::assertCount(12, $finance->mois);
        self::assertNull($finance->mois[0]->caProduit());
        self::assertSame('32500.00', $finance->mois[11]->caProduit()?->enTexte());
    }

    public function testCA3LeTableauEstTrieParMargePerdueDecroissanteAvecSonTotal(): void
    {
        $finance = $this->consulter();

        self::assertSame(['Back-office', 'Application terrain', 'Données RH'], array_map(static fn(LigneFinance $l): string => $l->nom, $finance->lignes));
        self::assertSame(['11000.00', '1000.00', '0.00'], array_map(static fn(LigneFinance $l): ?string => $l->margePerdue?->enTexte(), $finance->lignes));
        self::assertSame('12000.00', $finance->margePerdueTotale?->enTexte());
    }

    public function testLesProjetsSousLeurMargeVendueSontTriesParMontantPerduDecroissantQuelQueSoitLeTriDuTableau(): void
    {
        $finance = $this->consulter(new ConsulterFinance($this->filtres(), ColonneFinance::Nom, false));

        self::assertNotNull($finance->projetsSousMarge);
        self::assertSame(['Back-office', 'Application terrain'], array_map(static fn(LigneFinance $l): string => $l->nom, $finance->projetsSousMarge));
        self::assertSame('12000.00', Somme::des(array_map(static fn(LigneFinance $l): ?Quantite => $l->margePerdue, $finance->projetsSousMarge))?->enTexte(), 'La liste donne le total de la tuile.');
    }

    public function testLaMargePerdueDesProjetsCritiquesReprendLaMemeRegleRestreinteAuxProjetsDeSanteCritique(): void
    {
        $finance = $this->consulter();

        self::assertSame(['11000.00', 1], [$finance->margePerdueCritiques?->enTexte(), $finance->projetsCritiques]);
    }

    public function testLaMargePerdueDesProjetsCritiquesEstAbsenteQuandLesCoutsSontMasques(): void
    {
        $finance = $this->consulter(masquage: new MasquageEnMemoire(Role::Administrateur));

        self::assertNull($finance->margePerdueCritiques);
        self::assertSame(0, $finance->projetsCritiques);
    }

    public function testLaListeDesProjetsSousMargeEstAbsenteQuandLesCoutsSontMasques(): void
    {
        self::assertNull($this->consulter(masquage: new MasquageEnMemoire(Role::Administrateur))->projetsSousMarge);
    }

    public function testCA3UneMargeAuDessusDeLaVendueNeCompteJamaisCommeUnGain(): void
    {
        $c = array_find($this->consulter()->lignes, static fn(LigneFinance $l): bool => 'Données RH' === $l->nom);

        self::assertSame(['0.00', '-20.00', '16000.00', StatutMargeFinance::Conforme], [$c?->margePerdue?->enTexte(), $c?->ecartPoints?->enTexte(), $c?->ecartEuros?->enTexte(), $c?->statut]);
    }

    public function testCA3LesColonnesDeLaLigneDonnentProduitFactureResteEtAvance(): void
    {
        $a = array_find($this->consulter()->lignes, static fn(LigneFinance $l): bool => 'Application terrain' === $l->nom);

        self::assertSame(['100000.00', '10000.00', '12000.00', '0.00', '2000.00'], [$a?->montant->enTexte(), $a?->produit?->enTexte(), $a?->facture?->enTexte(), $a?->resteAFacturer?->enTexte(), $a?->avance?->enTexte()]);
        self::assertSame(['40.00', '39.00', '1.00'], [$a?->margeVendue?->enTexte(), $a?->margeATerminaison?->enTexte(), $a?->ecartPoints?->enTexte()]);
    }

    /** @return iterable<string, array{string, StatutMargeFinance}> */
    public static function seuils(): iterable
    {
        yield 'sous 2 points' => ['1.99', StatutMargeFinance::Conforme];
        yield 'à 2 points' => ['2.00', StatutMargeFinance::Vigilance];
        yield 'sous 6 points' => ['5.99', StatutMargeFinance::Vigilance];
        yield 'à 6 points' => ['6.00', StatutMargeFinance::Critique];
        yield 'marge au-dessus de la vendue' => ['-3.00', StatutMargeFinance::Conforme];
    }

    #[DataProvider('seuils')]
    public function testLeStatutDeLaMargeSuitLesSeuilsDeDeuxEtSixPointsDEcart(string $ecart, StatutMargeFinance $attendu): void
    {
        self::assertSame($attendu, StatutMargeFinance::depuis(Quantite::depuis($ecart)));
    }

    public function testCA4LesFiltresEtLaDateDuJourSontTransmisAuxLectures(): void
    {
        $lecture = $this->lecture();
        $filtres = new FiltresFinance(PeriodeFinance::Trimestre, '0198f6f2-8d6c-7a6b-9c5e-1f2a3b4c5d6e', 'regie');

        $this->handler($lecture)(new ConsulterFinance($filtres));

        self::assertSame($filtres, $lecture->derniersFiltres);
        self::assertSame('2026-12-28', $lecture->dernierJour?->format('Y-m-d'));
    }

    public function testCA4UnProjetSansActiviteSurLaPeriodeSortDuTableauMaisResteDansLeCarnet(): void
    {
        $donnees = $this->donnees(projets: [$this->projetC(joursPeriode: '0', facture: null)]);

        $finance = $this->handler($this->lecture($donnees))(new ConsulterFinance($this->filtres()));

        self::assertSame([], $finance->lignes);
        self::assertSame('60000.00', $finance->carnet?->enTexte());
    }

    public function testCA4LeTriParProduitEstDecroissantParDefautEtLeSensSInverse(): void
    {
        $decroissant = $this->consulter(new ConsulterFinance($this->filtres(), ColonneFinance::Produit, true));
        $croissant = $this->consulter(new ConsulterFinance($this->filtres(), ColonneFinance::Produit, false));

        self::assertSame(['Données RH', 'Application terrain', 'Back-office'], array_map(static fn(LigneFinance $l): string => $l->nom, $decroissant->lignes));
        self::assertSame(['Back-office', 'Application terrain', 'Données RH'], array_map(static fn(LigneFinance $l): string => $l->nom, $croissant->lignes));
    }

    public function testCA5LesCoutsMasquesSupprimentToutesLesMargesEtLeurTotalMaisGardentLaFacturationEtLeCarnet(): void
    {
        $finance = $this->consulter(masquage: new MasquageEnMemoire(Role::Administrateur));

        self::assertStringStartsWith('Masqué', (string) $finance->masque);
        self::assertSame([null, null, null], [$finance->margeATerminaison, $finance->margeVendue, $finance->margePerdueTotale]);
        foreach ($finance->lignes as $ligne) {
            self::assertSame([null, null, null, null, null], [$ligne->margeVendue, $ligne->margeATerminaison, $ligne->margePerdue, $ligne->ecartPoints, $ligne->ecartEuros]);
        }
        self::assertNotNull($finance->lignes[0]->facture);
        self::assertSame('183333.33', $finance->carnet?->enTexte());
    }

    public function testLeCaProduitMasqueNeLaisseAucuneTraceAuTitreDeLAdministrateur(): void
    {
        $finance = $this->consulter(masquage: new MasquageEnMemoire(Role::Administrateur));

        self::assertSame([null, null, null, null, null, null], [$finance->caProduit, $finance->niveauCa, $finance->cibleMin, $finance->cibleMax, $finance->resteAFacturer, $finance->avance]);
        foreach ($finance->mois as $mois) {
            self::assertNull($mois->caProduit());
        }
        foreach ($finance->lignes as $ligne) {
            self::assertSame([null, null, null], [$ligne->produit, $ligne->resteAFacturer, $ligne->avance]);
        }
    }

    public function testLeCaProduitMasqueLaisseLesMontantsQuiNEnDependentPas(): void
    {
        $finance = $this->consulter(masquage: new MasquageEnMemoire(Role::Administrateur));

        self::assertNotNull($finance->aEmettre->total);
        self::assertNotEmpty($finance->poids->lignes);
        self::assertNotNull($finance->retard->montant);
        self::assertSame(array_map(static fn(MoisFinance $m): ?string => $m->facture?->enTexte(), $this->consulter()->mois), array_map(static fn(MoisFinance $m): ?string => $m->facture?->enTexte(), $finance->mois));
    }

    public function testLeDirecteurVoitToujoursLeCaProduitSaCibleEtLeResteAFacturer(): void
    {
        $finance = $this->consulter(masquage: new MasquageEnMemoire(Role::Directeur));

        self::assertSame(['32500.00', '2500.00'], [$finance->caProduit?->enTexte(), $finance->resteAFacturer?->enTexte()]);
        self::assertNotNull($finance->niveauCa);
        self::assertNotNull($finance->cibleMin);
        self::assertNotNull($finance->mois[11]->caProduit());
    }

    public function testCA5LeTriParMargePerdueOuParProduitPasseAuContratQuandLesCoutsSontMasquesEtAucunOrdreNeDeduitLesMargesNiLeProduit(): void
    {
        foreach ([ColonneFinance::MargePerdue, ColonneFinance::Produit] as $colonne) {
            $finance = $this->consulter(new ConsulterFinance($this->filtres(), $colonne, false), new MasquageEnMemoire(Role::Administrateur));

            self::assertSame(ColonneFinance::Contrat, $finance->tri);
            self::assertTrue($finance->descendant);
            self::assertSame(['Application terrain', 'Données RH', 'Back-office'], array_map(static fn(LigneFinance $l): string => $l->nom, $finance->lignes), $colonne->value);
        }
    }

    public function testLeDirecteurVoitLesMargesMemeSiLeFiltreNeLaisseQueDeuxPersonnes(): void
    {
        $finance = $this->consulter(masquage: new MasquageEnMemoire(Role::Directeur), personnes: 2);

        self::assertNull($finance->masque);
        self::assertNotNull($finance->margeATerminaison);
    }

    public function testSansProjetNiTempsRienNEstInvente(): void
    {
        $vide = new DonneesFinance(array_map(static fn(): MoisFinance => new MoisFinance(Periode::mois(new \DateTimeImmutable('2026-12-01'), new \DateTimeImmutable('2026-12-28')), [], null, null), range(1, 12)), [], new RetardFacturation(0, null, null, null, 0), 0);

        $finance = $this->handler($this->lecture($vide))(new ConsulterFinance($this->filtres()));

        self::assertSame([null, null, null, null, null, null, null], [$finance->caProduit, $finance->niveauCa, $finance->margeATerminaison, $finance->carnet, $finance->resteAFacturer, $finance->avance, $finance->margePerdueTotale]);
        self::assertSame([], $finance->lignes);
    }

    public function testLaColonneInconnueDeLURLRevientAuTriParDefaut(): void
    {
        self::assertSame(ColonneFinance::MargePerdue, ColonneFinance::depuis('n\'importe quoi'));
        self::assertSame(ColonneFinance::Facture, ColonneFinance::depuis('facture'));
    }

    public function testLesFacturesAEmettreEtLePoidsDesClientsViennentDeLaLecture(): void
    {
        $finance = $this->consulter();

        self::assertSame(['Jalon en retard', 5, 2, '8000.00'], [$finance->aEmettre->echeances[0]->projet, $finance->aEmettre->echeances[0]->joursRetard, $finance->aEmettre->nombre, $finance->aEmettre->total?->enTexte()]);
        self::assertSame(['Énergies du Ponant', 60, 100], [$finance->poids->lignes[0]->nom, $finance->poids->lignes[0]->pourcent, $finance->poids->partCumulee]);
    }

    public function testSansEcheanceNiContratActifLesDeuxBlocsSontVidesSansChiffreInvente(): void
    {
        $vide = new DonneesFinance([], [], new RetardFacturation(0, null, null, null, 0), 0);
        $finance = $this->handler(new FinanceEnMemoire($vide))(new ConsulterFinance($this->filtres()));

        self::assertSame([[], 0, null], [$finance->aEmettre->echeances, $finance->aEmettre->nombre, $finance->aEmettre->total]);
        self::assertTrue($finance->poids->estVide());
    }

    private function consulter(?ConsulterFinance $requete = null, ?MasquageEnMemoire $masquage = null, int $personnes = 4): Finance
    {
        return $this->handler($this->lecture($this->donnees(personnes: $personnes)), $masquage)($requete ?? new ConsulterFinance($this->filtres()));
    }

    private function filtres(): FiltresFinance
    {
        return new FiltresFinance(PeriodeFinance::DouzeMois, null, null);
    }

    private function handler(FinanceEnMemoire $lecture, ?MasquageEnMemoire $masquage = null): ConsulterFinanceHandler
    {
        return new ConsulterFinanceHandler($lecture, CiblesBuEnMemoire::parDefaut(), $masquage ?? new MasquageEnMemoire(Role::Directeur), new HorlogeFixe());
    }

    private function lecture(?DonneesFinance $donnees = null): FinanceEnMemoire
    {
        return new FinanceEnMemoire($donnees ?? $this->donnees());
    }

    /** @param list<ProjetFinance>|null $projets */
    private function donnees(?array $projets = null, int $personnes = 4): DonneesFinance
    {
        $mois = [];
        for ($rang = 0; $rang < 12; ++$rang) {
            $premier = (new \DateTimeImmutable('2026-01-01'))->modify("+{$rang} months");
            $decembre = 11 === $rang;
            $mois[] = new MoisFinance(
                Periode::mois($premier, new \DateTimeImmutable('2026-12-28')),
                $decembre ? [new ProjetValorise(Quantite::depuis('100000'), Quantite::depuis('200'), Quantite::depuis('20'), null), new ProjetValorise(Quantite::depuis('50000'), Quantite::depuis('100'), Quantite::depuis('5'), null), new ProjetValorise(Quantite::depuis('80000'), Quantite::depuis('40'), Quantite::depuis('10'), null)] : [],
                $decembre ? Quantite::depuis('32000') : null,
                $decembre ? Quantite::depuis('8000') : null,
            );
        }

        return new DonneesFinance($mois, $projets ?? [$this->projetA(), $this->projetB(), $this->projetC()], new RetardFacturation(1, Quantite::depuis('3000'), 'Application terrain', 'Jalon 0', 27), $personnes, new FacturesAEmettre([new EcheanceAEmettre('Jalon en retard', new \DateTimeImmutable('2026-12-23'), Quantite::depuis('3000'), 5), new EcheanceAEmettre('Jalon suivant', new \DateTimeImmutable('2026-12-30'), Quantite::depuis('5000'), 0)], 2, Quantite::depuis('8000')), [new MontantClient('Énergies du Ponant', Quantite::depuis('60000')), new MontantClient('Coopérative du Marais', Quantite::depuis('40000'))]);
    }

    private function projetA(): ProjetFinance
    {
        return new ProjetFinance('a', 'Application terrain', 'Énergies du Ponant', Quantite::depuis('100000'), Quantite::depuis('200'), Quantite::depuis('60000'), Quantite::depuis('1000'), Quantite::depuis('20'), Quantite::depuis('180'), Quantite::depuis('6000'), Quantite::depuis('20'), Quantite::depuis('12000'));
    }

    private function projetB(): ProjetFinance
    {
        return new ProjetFinance('b', 'Back-office', 'Coopérative du Marais', Quantite::depuis('50000'), Quantite::depuis('100'), Quantite::depuis('25000'), Quantite::zero(), Quantite::depuis('10'), Quantite::depuis('20'), Quantite::depuis('12000'), Quantite::depuis('5'), null, SanteProjet::Critique);
    }

    private function projetC(string $joursPeriode = '10', ?string $facture = '20000'): ProjetFinance
    {
        return new ProjetFinance('c', 'Données RH', 'Cliniques Aubrac', Quantite::depuis('80000'), Quantite::depuis('40'), Quantite::depuis('48000'), Quantite::zero(), Quantite::depuis('10'), Quantite::depuis('30'), Quantite::depuis('8000'), Quantite::depuis($joursPeriode), null === $facture ? null : Quantite::depuis($facture));
    }
}
