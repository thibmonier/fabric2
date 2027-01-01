<?php

declare(strict_types=1);

namespace App\Tests\Integration\Statistiques;

use App\Statistiques\Domain\ChiffresBuLecture;
use App\Statistiques\Domain\MoisChiffres;
use App\Statistiques\Domain\Periode;
use App\Statistiques\Infrastructure\Doctrine\DbalChiffresBuLecture;
use App\Tests\Support\Projet\BaseProjets;
use Doctrine\DBAL\Connection;
use PHPUnit\Framework\Attributes\Group;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Uid\Uuid;
use Zenstruck\Foundry\Test\ResetDatabase;

// US-020 : agrégats mensuels de la BU en PostgreSQL (CA-3 tendance, CA-5 données incomplètes). « Aujourd'hui » = lundi 28/12/2026.
final class ChiffresBuLectureTest extends KernelTestCase
{
    use ResetDatabase;

    private BaseProjets $base;
    private string $projet;

    protected function setUp(): void
    {
        $this->base = new BaseProjets($this->connexion());
        $this->base->definirCoutProfil('dev', '300');
        $this->projet = $this->base->creerProjet(montantContrat: '100000');
    }

    public function testLeTempsDuMoisDonneLesJoursFacturablesLeDisponibleEtLesPersonnes(): void
    {
        $this->decembre();

        $mois = $this->decembreLu();

        // 2 personnes facturables × 20 jours ouvrés − 5 jours de congés.
        self::assertSame('20.00', $mois->joursFacturables?->enTexte());
        self::assertSame('35.00', $mois->disponible?->enTexte());
        self::assertSame('5.00', $mois->conges->enTexte());
        self::assertSame(2, $mois->personnes);
    }

    public function testLesAffectationsDuMoisAdditionnentFermeEtProvisoire(): void
    {
        $this->decembre();

        self::assertSame('5.00', $this->decembreLu()->affectes?->enTexte());
    }

    public function testLIntercontratNeJugeQueLesSemainesDontLeStaffingEstConnu(): void
    {
        $this->decembre();

        $mois = $this->decembreLu();

        // Une seule semaine affectée (14/12) : 2 personnes × 5 jours, aucun congé cette semaine-là ; 5 jours affectés, soit 50 % d'intercontrat.
        self::assertSame('10.00', $mois->disponibleStaffe?->enTexte());
        self::assertSame('50.00', $mois->intercontrat()?->enTexte());
    }

    public function testLeCaProduitEtLeCoutDesJoursSontCalculesParProjetValorise(): void
    {
        $this->decembre();

        $projets = $this->decembreLu()->projets;

        self::assertCount(1, $projets);
        self::assertSame(['100000.00', '200.00', '20.00', '6000.00'], [$projets[0]->montant->enTexte(), $projets[0]->budgetJours->enTexte(), $projets[0]->jours->enTexte(), $projets[0]->cout?->enTexte()]);
        self::assertSame('10000.00', $this->decembreLu()->caProduit()?->enTexte());
        self::assertSame('40.00', $this->decembreLu()->marge()?->enTexte());
    }

    public function testUnTarifManquantRendLeCoutNonCalculable(): void
    {
        $this->decembre();
        $this->base->ajouterTempsDe($this->base->creerCollaborateur('sans-tarif'), $this->projet, null, '2026-12-09', '1');

        $projets = $this->decembreLu()->projets;

        self::assertNull($projets[0]->cout);
        self::assertNull($this->decembreLu()->marge());
    }

    public function testLeCarnetPrendLeDernierFaitDuProjetAvantLaFinDeLaPeriode(): void
    {
        $this->decembre();
        $this->connexion()->insert('fait_quotidien_projet', ['projet_id' => $this->projet, 'jour' => '2026-12-10', 'consomme_jours' => '10', 'raf_jours' => '90', 'statut_calcule' => 'complet']);
        $this->connexion()->insert('fait_quotidien_projet', ['projet_id' => $this->projet, 'jour' => '2026-12-20', 'consomme_jours' => '20', 'raf_jours' => '30', 'statut_calcule' => 'complet']);
        $this->connexion()->insert('fait_quotidien_projet', ['projet_id' => $this->projet, 'jour' => '2026-12-30', 'consomme_jours' => '60', 'raf_jours' => '0', 'statut_calcule' => 'complet']);

        $carnet = $this->decembreLu()->carnet;

        self::assertCount(1, $carnet);
        self::assertSame(['100000.00', '20.00', '30.00'], [$carnet[0]->montant->enTexte(), $carnet[0]->consomme->enTexte(), $carnet[0]->resteAFaire?->enTexte()]);
        self::assertSame('60000.00', $this->decembreLu()->carnet()?->enTexte());
    }

    public function testSansFaitLeProjetEntreDansLeCarnetSansResteAFaire(): void
    {
        $this->decembre();

        $carnet = $this->decembreLu()->carnet;

        self::assertNull($carnet[0]->resteAFaire);
        self::assertNull($this->decembreLu()->carnet());
    }

    public function testLaFacturationDuMoisCompteLesEcheancesFactureesDuMoisSeulement(): void
    {
        $this->decembre();
        $this->base->ajouterEcheance($this->projet, 'Solde', '2026-12-31', '9999', 'a_facturer');
        $this->base->ajouterEcheance($this->projet, 'Novembre', '2026-11-30', '8888', 'facturee', '2026-11-30');

        self::assertSame('12000.00', $this->decembreLu()->facture?->enTexte());
    }

    public function testLePrevuDuMoisAdditionneToutesLesEcheancesPrevuesDuMoisQuelqueSoitLeStatut(): void
    {
        $this->decembre();
        $this->base->ajouterEcheance($this->projet, 'Solde', '2026-12-31', '9999', 'a_facturer');
        $this->base->ajouterEcheance($this->projet, 'Novembre', '2026-11-30', '8888', 'facturee', '2026-11-30');
        $this->base->ajouterEcheance($this->projet, 'Janvier', '2027-01-04', '7777', 'prevue');

        // US-044 CA-1 : 12 000 € déjà facturés + 9 999 € à facturer, prévus en décembre ; novembre et janvier n'en font pas partie.
        self::assertSame('21999.00', $this->decembreLu()->complements?->prevu?->enTexte());
    }

    public function testSansEcheancePrevueLePrevuEstAbsentEtJamaisZero(): void
    {
        $this->decembre();

        // US-044 CA-3 : octobre n'a aucune échéance prévue ; la lecture le dit (compléments connus, prévu nul), jamais « 0 ».
        $octobre = $this->lire(['2026-10'])[0];

        self::assertNotNull($octobre->complements);
        self::assertNull($octobre->complements->prevu);
    }

    public function testLesPersonnesSansMissionSontCellesSansAffectationNiCongesSurLaSemaineDeLaFinDePeriode(): void
    {
        $this->decembre();

        // US-044 CA-2 : la semaine du lundi 28/12 (fin de période) n'a aucune affectation : les deux personnes facturables sont sans mission.
        self::assertSame(2, $this->decembreLu()->complements?->sansMission);
    }

    public function testUnePersonneAffecteeOuEnCongesNEstPasSansMission(): void
    {
        $this->decembre();
        $this->base->ajouterAffectation($this->projet, $this->premierCollaborateur(), '2026-12-28', '3');
        $this->base->ajouterAbsence($this->deuxiemeCollaborateur(), '2026-12-28', '5');

        self::assertSame(0, $this->decembreLu()->complements?->sansMission);
    }

    public function testUneSemaineProvisoireNEstPasSansMission(): void
    {
        $this->decembre();
        $this->base->ajouterAffectation($this->projet, $this->premierCollaborateur(), '2026-12-28', '2', 'provisoire');

        // US-044 CA-4 (cas limite) : le provisoire est une mission ; seule la seconde personne reste sans mission.
        self::assertSame(1, $this->decembreLu()->complements?->sansMission);
    }

    public function testSansPersonneFacturableLeNombreDeSansMissionEstAbsent(): void
    {
        self::assertNull($this->decembreLu()->complements?->sansMission);
        self::assertNotNull($this->decembreLu()->complements);
    }

    public function testCA5UnMoisSansImportDeTempsNAPasDeJoursFacturablesNiDeCa(): void
    {
        $this->decembre();

        $octobre = $this->lire(['2026-10'])[0];

        self::assertNull($octobre->joursFacturables);
        self::assertNull($octobre->tace());
        self::assertNull($octobre->caProduit());
        self::assertNull($octobre->facture);
        self::assertNull($octobre->affectes);
    }

    public function testCA3LaTendanceRetourneLesMoisDemandesDansLOrdre(): void
    {
        $this->decembre();

        $mois = $this->lire(['2026-10', '2026-11', '2026-12']);

        self::assertSame(['2026-10', '2026-11', '2026-12'], array_map(static fn(MoisChiffres $m): string => $m->periode->cle(), $mois));
        self::assertSame('20.00', $mois[2]->joursFacturables?->enTexte());
    }

    public function testLaFraicheurEstLeDernierImportAppliqueDeChaqueSource(): void
    {
        $this->importer('temps', 'applique', '2026-12-20T06:00:00+01:00');
        $this->importer('temps', 'applique', '2026-12-18T06:00:00+01:00');
        $this->importer('temps', 'rejete', '2026-12-27T06:00:00+01:00');

        $fraicheurs = $this->lecture()->fraicheurs();

        self::assertSame('2026-12-20T06:00:00+01:00', $fraicheurs['temps']?->setTimezone(new \DateTimeZone('Europe/Paris'))->format('c'));
        self::assertNull($fraicheurs['echeances']);
        self::assertNull($fraicheurs['affectations']);
        self::assertNull($fraicheurs['absences']);
    }

    #[Group('performance')]
    public function testLaLectureDesSixMoisResteSous200Millisecondes(): void
    {
        $this->decembre();
        $this->lire(['2026-12']); // échauffe la connexion
        $duree = \INF;
        for ($essai = 0; $essai < 5; ++$essai) {
            $debut = microtime(true);
            $this->lire(['2026-07', '2026-08', '2026-09', '2026-10', '2026-11', '2026-12']);
            $duree = min($duree, (microtime(true) - $debut) * 1000);
        }

        self::assertLessThan(200, $duree, 'Budget du shortcut : pas de table de faits mensuels tant que la lecture reste sous 200 ms.');
    }

    /** Deux personnes facturables : 10 jours chacune en décembre sur le projet (lot de 200 jours), 5 jours de congés, 5 jours affectés, 12 000 € facturés. */
    private function decembre(): void
    {
        $lot = $this->base->creerLot($this->projet, '200');
        $premiere = $this->base->creerCollaborateur('dev');
        $seconde = $this->base->creerCollaborateur('dev');
        $this->base->ajouterTempsDe($premiere, $this->projet, $lot, '2026-12-07', '10');
        $this->base->ajouterTempsDe($seconde, $this->projet, $lot, '2026-12-08', '10');
        $this->base->ajouterAbsence($premiere, '2026-12-07', '5');
        $this->base->ajouterAffectation($this->projet, $premiere, '2026-12-14', '3');
        $this->base->ajouterAffectation($this->projet, $seconde, '2026-12-14', '2', 'provisoire');
        $this->base->ajouterEcheance($this->projet, 'Jalon 1', '2026-12-10', '12000', 'facturee', '2026-12-10');
    }

    private function premierCollaborateur(): string
    {
        return $this->collaborateurs()[0];
    }

    private function deuxiemeCollaborateur(): string
    {
        return $this->collaborateurs()[1];
    }

    /** @return list<string> les deux personnes facturables du mois, dans l'ordre de création */
    private function collaborateurs(): array
    {
        /** @var list<string> $ids */
        $ids = $this->connexion()->fetchFirstColumn('SELECT id FROM collaborateur WHERE facturable ORDER BY id');

        return $ids;
    }

    private function decembreLu(): MoisChiffres
    {
        return $this->lire(['2026-12'])[0];
    }

    /**
     * @param list<string> $mois
     *
     * @return list<MoisChiffres>
     */
    private function lire(array $mois): array
    {
        $aujourdhui = new \DateTimeImmutable('2026-12-28');

        return $this->lecture()->chiffres(array_map(static fn(string $m): Periode => Periode::mois(new \DateTimeImmutable($m . '-01'), $aujourdhui), $mois));
    }

    private function importer(string $type, string $statut, string $appliqueLe): void
    {
        $source = $this->connexion()->fetchOne('SELECT id FROM source LIMIT 1');
        $this->connexion()->insert('import', [
            'id' => Uuid::v7()->toRfc4122(), 'type_objet' => $type, 'statut' => $statut, 'lignes' => 1,
            'recu_le' => $appliqueLe, 'applique_le' => $appliqueLe, 'source_id' => $source,
        ]);
    }

    private function lecture(): ChiffresBuLecture
    {
        return new DbalChiffresBuLecture($this->connexion());
    }

    private function connexion(): Connection
    {
        return self::getContainer()->get(Connection::class);
    }
}
