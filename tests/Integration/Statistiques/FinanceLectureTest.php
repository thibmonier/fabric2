<?php

declare(strict_types=1);

namespace App\Tests\Integration\Statistiques;

use App\Statistiques\Domain\DonneesFinance;
use App\Statistiques\Domain\FiltresFinance;
use App\Statistiques\Domain\FinanceLecture;
use App\Statistiques\Domain\MoisFinance;
use App\Statistiques\Domain\PeriodeFinance;
use App\Statistiques\Infrastructure\Doctrine\DbalFinanceLecture;
use App\Tests\Support\Projet\BaseProjets;
use Doctrine\DBAL\Connection;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Zenstruck\Foundry\Test\ResetDatabase;

// US-048 : lectures de l'écran Finance en PostgreSQL (CA-2 graphiques, CA-3 tableau, CA-4 filtres). « Aujourd'hui » = lundi 28/12/2026.
final class FinanceLectureTest extends KernelTestCase
{
    use ResetDatabase;

    private BaseProjets $base;
    private string $projet;
    private string $autreClient;
    private string $autreProjet;

    protected function setUp(): void
    {
        $this->base = new BaseProjets($this->connexion());
        $this->base->definirCoutProfil('dev', '300');
        // Projet A (client par défaut, forfait) : 100 000 € pour 200 jours ; projet B (autre client, régie) : 50 000 € pour 100 jours.
        $this->projet = $this->base->creerProjet(montantContrat: '100000', coutPrevu: '60000', achats: '1000');
        $lotA = $this->base->creerLot($this->projet, '200');
        $this->autreClient = $this->base->creerClient('Banque du Littoral');
        $this->autreProjet = $this->base->creerProjet(montantContrat: '50000', clientId: $this->autreClient, type: 'regie');
        $lotB = $this->base->creerLot($this->autreProjet, '100');
        $this->base->ajouterTempsDe($this->base->creerCollaborateur('dev'), $this->projet, $lotA, '2026-12-07', '20');
        $this->base->ajouterTempsDe($this->base->creerCollaborateur('dev'), $this->autreProjet, $lotB, '2026-11-10', '5');
        $this->connexion()->insert('fait_quotidien_projet', ['projet_id' => $this->projet, 'jour' => '2026-12-20', 'consomme_jours' => '20', 'raf_jours' => '180', 'statut_calcule' => 'complet']);
        $this->base->ajouterEcheance($this->projet, 'Jalon 1', '2026-12-10', '12000', 'facturee', '2026-12-10');
        $this->base->ajouterEcheance($this->projet, 'Jalon 2', '2026-12-30', '5000');
        $this->base->ajouterEcheance($this->projet, 'Jalon 0', '2026-12-01', '3000');
    }

    public function testCA2LeCaProduitDeChaqueMoisEstCalculeParProjetEtUnMoisSansTempsResteAbsent(): void
    {
        $mois = $this->lire()->mois;

        self::assertCount(12, $mois);
        self::assertSame(['2026-01', '2026-12'], [$mois[0]->periode->cle(), $mois[11]->periode->cle()]);
        self::assertSame('10000.00', $mois[11]->caProduit()?->enTexte());
        self::assertSame('2500.00', $mois[10]->caProduit()?->enTexte());
        self::assertNull($mois[0]->caProduit());
    }

    public function testCA2LEcheancierDistingueLeFactureEtLAFacturerDuMois(): void
    {
        $mois = $this->lire()->mois;

        // Décembre : 12 000 € facturés ; 5 000 € (30/12, après aujourd'hui) et 3 000 € (1/12, en retard) restent à facturer.
        self::assertSame(['12000.00', '8000.00'], [$mois[11]->facture?->enTexte(), $mois[11]->aFacturer?->enTexte()]);
        self::assertNull($mois[10]->facture);
        self::assertNull($mois[10]->aFacturer);
    }

    public function testLesFacturesAEmettreListentLesEcheancesNonFactureesParDateAvecLeRetardEtLeTotal(): void
    {
        $this->base->ajouterEcheance($this->autreProjet, 'Solde', '2027-01-15', '7000', 'prevue');

        $a = $this->lire()->aEmettre;

        // Jalon 0 (1/12, 27 jours de retard), Jalon 2 (30/12), Solde (15/1) ; la facturée (10/12) n'en fait pas partie.
        self::assertSame([3, '15000.00'], [$a->nombre, $a->total?->enTexte()]);
        self::assertSame(['2026-12-01', '2026-12-30', '2027-01-15'], array_map(static fn($e): string => $e->date->format('Y-m-d'), $a->echeances));
        self::assertSame([27, 0, 0], array_map(static fn($e): int => $e->joursRetard, $a->echeances));
        self::assertSame(['3000.00', $this->nomDe($this->autreProjet)], [$a->echeances[0]->montant->enTexte(), $a->echeances[2]->projet]);
    }

    public function testLesFacturesAEmettreSontLimiteesACinqLignesMaisLeTotalPorteSurToutes(): void
    {
        foreach (range(1, 6) as $n) {
            $this->base->ajouterEcheance($this->projet, 'Extra ' . $n, '2027-02-0' . $n, '1000');
        }

        $a = $this->lire()->aEmettre;

        self::assertCount(5, $a->echeances);
        self::assertSame([8, '14000.00'], [$a->nombre, $a->total?->enTexte()]);
    }

    public function testLesFacturesAEmettreSuiventLesFiltresClientEtTypeMaisPasLaPeriode(): void
    {
        $this->base->ajouterEcheance($this->autreProjet, 'Solde', '2027-01-15', '7000', 'prevue');

        $parClient = $this->lire(new FiltresFinance(PeriodeFinance::Trimestre, $this->autreClient, null))->aEmettre;
        $parType = $this->lire(new FiltresFinance(PeriodeFinance::DouzeMois, null, 'forfait'))->aEmettre;

        self::assertSame([1, '7000.00'], [$parClient->nombre, $parClient->total?->enTexte()]);
        self::assertSame([2, '8000.00'], [$parType->nombre, $parType->total?->enTexte()]);
    }

    public function testLePoidsDesClientsCumuleLesContratsDesProjetsActifsSansLeFiltreClient(): void
    {
        $termine = $this->base->creerProjet(montantContrat: '30000', clientId: $this->autreClient);
        $this->connexion()->update('projet', ['fin_prevue' => '2026-11-30'], ['id' => $termine]);
        $this->base->creerProjet(montantContrat: null);

        $poids = $this->lire(new FiltresFinance(PeriodeFinance::DouzeMois, $this->autreClient, null))->poids;
        $regie = $this->lire(new FiltresFinance(PeriodeFinance::DouzeMois, null, 'regie'))->poids;

        self::assertSame([['Client de test', '100000.00'], ['Banque du Littoral', '50000.00']], array_map(static fn($m): array => [$m->nom, $m->montant->enTexte()], $poids));
        self::assertSame([['Banque du Littoral', '50000.00']], array_map(static fn($m): array => [$m->nom, $m->montant->enTexte()], $regie));
    }

    public function testSansEcheanceNiContratLesDeuxBlocsSontVides(): void
    {
        $this->connexion()->executeStatement('DELETE FROM echeance');
        $this->connexion()->executeStatement('UPDATE projet SET montant_contrat = NULL');

        $donnees = $this->lire();

        self::assertSame([[], 0, null, []], [$donnees->aEmettre->echeances, $donnees->aEmettre->nombre, $donnees->aEmettre->total, $donnees->poids]);
    }

    public function testCA3LeTableauDonneParProjetLeContratLeProduitLeFactureEtLesCoutsDesMarges(): void
    {
        $projets = $this->lire()->projets;

        self::assertCount(2, $projets);
        $a = array_find($projets, fn($p): bool => $p->id === $this->projet);
        self::assertNotNull($a);
        self::assertSame([$this->nomDe($this->projet), 'Client de test'], [$a->nom, $a->client]);
        self::assertSame(['100000.00', '200.00', '60000.00', '1000.00'], [$a->montant->enTexte(), $a->budgetJours->enTexte(), $a->coutPrevu?->enTexte(), $a->achats->enTexte()]);
        self::assertSame(['20.00', '180.00', '6000.00'], [$a->consomme->enTexte(), $a->resteAFaire?->enTexte(), $a->coutConsomme?->enTexte()]);
        self::assertSame(['20.00', '12000.00'], [$a->joursPeriode->enTexte(), $a->facture?->enTexte()]);
    }

    public function testUnTarifManquantRendLeCoutConsommeNonCalculable(): void
    {
        $this->base->ajouterTempsDe($this->base->creerCollaborateur('sans-tarif'), $this->projet, null, '2026-12-08', '1');

        $a = array_find($this->lire()->projets, fn($p): bool => $p->id === $this->projet);

        self::assertNull($a?->coutConsomme);
    }

    public function testCA4LeFiltreClientNeGardeQueLesProjetsDuClientSurLesTroisFamilles(): void
    {
        $donnees = $this->lire(new FiltresFinance(PeriodeFinance::DouzeMois, $this->autreClient, null));

        self::assertSame([$this->autreProjet], array_map(static fn($p): string => $p->id, $donnees->projets));
        self::assertNull($donnees->mois[11]->caProduit());
        self::assertSame('2500.00', $donnees->mois[10]->caProduit()?->enTexte());
        self::assertNull($donnees->mois[11]->facture);
        self::assertSame(0, $donnees->retard->echeances);
        self::assertSame(1, $donnees->personnes);
    }

    // US-058 CA-2 : le chef de projet filtre les trois familles comme le client et le type.
    public function testUS058LeFiltreChefDeProjetNeGardeQueSesProjetsEtSesPersonnes(): void
    {
        $projetAlex = $this->base->creerProjet(chefProjetCode: 'alex-cp', montantContrat: '30000');
        $this->base->ajouterTempsDe($this->base->creerCollaborateur('dev'), $projetAlex, $this->base->creerLot($projetAlex, '100'), '2026-12-08', '4');

        $donnees = $this->lire(FiltresFinance::depuis(null, null, null, 'alex-cp'));

        self::assertSame([$projetAlex], array_map(static fn($p): string => $p->id, $donnees->projets));
        self::assertSame(1, $donnees->personnes);
        self::assertSame(['alex-cp', 'camille-cp'], $this->lecture()->chefsDeProjet());
        self::assertCount(2, $this->lire(FiltresFinance::depuis(null, null, null, 'camille-cp'))->projets);
    }

    public function testCA4LeFiltreTypeNeGardeQueLesProjetsDeCeType(): void
    {
        $donnees = $this->lire(new FiltresFinance(PeriodeFinance::DouzeMois, null, 'forfait'));

        self::assertSame([$this->projet], array_map(static fn($p): string => $p->id, $donnees->projets));
        self::assertNull($donnees->mois[10]->caProduit());
    }

    public function testCA4LeTrimestreNeGardeQueLesMoisDuTrimestreEtLesProjetsActifsDessus(): void
    {
        $donnees = $this->lire(new FiltresFinance(PeriodeFinance::Trimestre, null, null));

        self::assertSame(['2026-10', '2026-11', '2026-12'], array_map(static fn(MoisFinance $m): string => $m->periode->cle(), $donnees->mois));
        // Le temps du projet B date de novembre : il est dans le trimestre ; le facturé de A (10/12) aussi.
        self::assertSame('20.00', array_find($donnees->projets, fn($p): bool => $p->id === $this->projet)?->joursPeriode->enTexte());
    }

    public function testLeTempsHorsPeriodeNEstPasCompteDansLeProduitDuTableau(): void
    {
        $this->base->ajouterTempsDe($this->base->creerCollaborateur('dev'), $this->projet, null, '2026-03-02', '7');

        $trimestre = array_find($this->lire(new FiltresFinance(PeriodeFinance::Trimestre, null, null))->projets, fn($p): bool => $p->id === $this->projet);
        $annee = array_find($this->lire()->projets, fn($p): bool => $p->id === $this->projet);

        self::assertSame('20.00', $trimestre?->joursPeriode->enTexte());
        self::assertSame('27.00', $annee?->joursPeriode->enTexte());
    }

    public function testLaFacturationEnRetardCompteLesEcheancesNonFactureesDontLaDateEstPasseeEtNommeLaPlusAncienne(): void
    {
        $retard = $this->lire()->retard;

        self::assertSame([1, '3000.00', $this->nomDe($this->projet), 'Jalon 0', 27], [$retard->echeances, $retard->montant?->enTexte(), $retard->projet, $retard->libelle, $retard->jours]);
    }

    public function testSansEcheanceEnRetardLeMontantEstAbsent(): void
    {
        $this->connexion()->executeStatement("UPDATE echeance SET statut = 'facturee', date_facturation = date_prevue WHERE libelle = 'Jalon 0'");

        $retard = $this->lire()->retard;

        self::assertSame(0, $retard->echeances);
        self::assertNull($retard->montant);
    }

    public function testLesPersonnesSontCellesDontLeTempsFondeLeCout(): void
    {
        self::assertSame(2, $this->lire()->personnes);
    }

    public function testLesClientsSontListesParNom(): void
    {
        $clients = array_map(static fn($c): string => $c->nom, $this->lecture()->clients());

        self::assertSame(['Banque du Littoral', 'Client de test'], $clients);
    }

    private function nomDe(string $projet): string
    {
        $nom = $this->connexion()->fetchOne('SELECT nom FROM projet WHERE id = ?', [$projet]);

        return \is_string($nom) ? $nom : throw new \UnexpectedValueException('Nom attendu.');
    }

    private function lire(?FiltresFinance $filtres = null): DonneesFinance
    {
        return $this->lecture()->lire($filtres ?? new FiltresFinance(PeriodeFinance::DouzeMois, null, null), new \DateTimeImmutable('2026-12-28'));
    }

    private function lecture(): FinanceLecture
    {
        return new DbalFinanceLecture($this->connexion());
    }

    private function connexion(): Connection
    {
        return self::getContainer()->get(Connection::class);
    }
}
