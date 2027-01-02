<?php

declare(strict_types=1);

namespace App\Tests\Integration\Integration;

use App\Integration\Application\ConsulterEcartsSources\ConsulterEcartsSources;
use App\Integration\Application\ConsulterEcartsSources\ConsulterEcartsSourcesHandler;
use App\Integration\Infrastructure\Fixtures\JeuFictifFixtures;
use App\Integration\Infrastructure\Fixtures\SourcesFixtures;
use App\Projet\Application\ConsulterTemps\ConsulterTemps;
use App\Projet\Application\ConsulterTemps\ConsulterTempsHandler;
use App\Projet\Application\Staffing\ConfronterStaffingHandler;
use App\Statistiques\Application\ConsulterRessources\ConsulterRessourcesHandler;
use Doctrine\DBAL\Connection;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Zenstruck\Foundry\Test\ResetDatabase;

// US-008 (démo) : `doctrine:fixtures:load --group=jeu-fictif --append` importe fixtures/csv et saisit quelques restes à faire,
// pour que la fiche d'un projet de la demo montre un atterrissage et les deux marges.
final class JeuFictifFixturesTest extends KernelTestCase
{
    use ResetDatabase;

    public function testLeJeuFictifEstImporteAvecDesRestesAFaireEtLesFichesDemontrentLesCinqCas(): void
    {
        $this->charger();
        $connexion = self::getContainer()->get(Connection::class);

        self::assertSame(12, $connexion->fetchOne('SELECT COUNT(*) FROM projet'));
        self::assertGreaterThanOrEqual(4, $connexion->fetchOne('SELECT COUNT(DISTINCT l.projet_id) FROM reste_a_faire r JOIN lot l ON l.id = r.lot_id'));
        self::assertSame(0, $connexion->fetchOne('SELECT COUNT(*) FROM anomalie'));
        self::assertSame(24, $connexion->fetchOne('SELECT COUNT(*) FROM echeance'));
        self::assertGreaterThan(250, $connexion->fetchOne('SELECT COUNT(*) FROM affectation'));
        self::assertSame(8, $connexion->fetchOne('SELECT COUNT(*) FROM absence'));
        // les fichiers du dépôt ne sont jamais supprimés par le traitement de l'import
        foreach (['01-clients', '02-collaborateurs', '03-projets', '04-lots', '05-temps', '06-couts-profil', '07-echeances', '08-affectations', '09-absences'] as $fichier) {
            self::assertFileExists(\dirname(__DIR__, 3) . '/fixtures/csv/' . $fichier . '.csv');
        }
    }

    // US-053 : « Poids des clients » ne doit pas dire « 4 clients font 100 % » : six clients portent un contrat actif, sans doublon au rechargement.
    public function testLeJeuFictifPorteDesContratsActifsChezSixClientsSansDoublonAuRechargement(): void
    {
        $this->charger();
        $connexion = self::getContainer()->get(Connection::class);

        self::assertSame(6, $connexion->fetchOne('SELECT COUNT(DISTINCT client_id) FROM projet WHERE montant_contrat IS NOT NULL'));

        $this->charger(sources: false);

        self::assertSame(6, $connexion->fetchOne('SELECT COUNT(*) FROM client'));
        self::assertSame(12, $connexion->fetchOne('SELECT COUNT(*) FROM projet'));
    }

    public function testRechargerLeJeuNeDuppliquePasLesRestesAFaire(): void
    {
        $this->charger();
        $connexion = self::getContainer()->get(Connection::class);
        $premier = $connexion->fetchOne('SELECT COUNT(*) FROM reste_a_faire');

        $this->charger(sources: false);

        self::assertSame($premier, $connexion->fetchOne('SELECT COUNT(*) FROM reste_a_faire'));
        self::assertSame(12, $connexion->fetchOne('SELECT COUNT(*) FROM projet'));
    }

    public function testLeJeuFictifDonneUnProchainJalonAuxProjetsSuivisSansDoublonAuRechargement(): void
    {
        $this->charger();
        $connexion = self::getContainer()->get(Connection::class);

        // US-013 : sans jalon, le point hebdomadaire désactive la confiance ; la démonstration en a besoin
        self::assertSame(12, $connexion->fetchOne('SELECT COUNT(DISTINCT projet_id) FROM jalon'));

        $this->charger(sources: false);

        self::assertSame(12, $connexion->fetchOne('SELECT COUNT(*) FROM jalon'));
    }

    public function testLeJeuFictifDeclareDesBesoinsSurTroisProjetsSansDoublonAuRechargement(): void
    {
        $this->charger();
        $connexion = self::getContainer()->get(Connection::class);

        self::assertSame(3, $connexion->fetchOne('SELECT COUNT(DISTINCT projet_id) FROM besoin'));
        self::assertSame(['ferme', 'probable'], $connexion->fetchFirstColumn('SELECT DISTINCT certitude FROM besoin ORDER BY certitude'));

        $this->charger(sources: false);

        self::assertSame(3, $connexion->fetchOne('SELECT COUNT(*) FROM besoin'));
    }

    public function testLeJeuFictifMontreSurLEcranStaffingDesLibresDesSousChargesDesSurchargesEtDesProvisoires(): void
    {
        $this->charger();

        $handler = self::getContainer()->get(ConsulterRessourcesHandler::class);
        $ressources = $handler();

        $statuts = array_merge(...array_map(static fn($p): array => array_map(static fn($c): string => $c->statut->value, $p->cellules), $ressources->personnes));
        foreach (['libre', 'sous_charge', 'surcharge', 'conges'] as $attendu) {
            self::assertContains($attendu, $statuts, $attendu);
        }
        self::assertGreaterThan(0, $ressources->provisoires->nombre);
        self::assertTrue($ressources->besoins->declare);
        self::assertGreaterThan(0, \count($ressources->actions));
    }

    // US-061 : la carte « Staffing prévu et reste à faire » a un projet couvert et un insuffisamment couvert à montrer. Le troisième état (reste à faire non saisi)
    // n'est pas dans le jeu : les douze projets ont un reste à faire (JeuDemoRealisteTest) et en retirer un changerait l'atterrissage et les montants d'accueil.
    public function testLeJeuFictifDonneUnProjetCouvertEtUnProjetInsuffisammentCouvert(): void
    {
        $this->charger();
        $connexion = self::getContainer()->get(Connection::class);
        $confronter = self::getContainer()->get(ConfronterStaffingHandler::class);

        $etats = [];
        foreach ($connexion->fetchFirstColumn('SELECT id FROM projet') as $projet) {
            $confrontation = $confronter(\is_string($projet) ? $projet : '');
            $etats[] = match (true) {
                null === $confrontation->ecart => 'sans_reste_a_faire',
                $confrontation->ecart->estCouvert() => 'couvert',
                default => 'insuffisant',
            };
        }

        foreach (['couvert', 'insuffisant'] as $attendu) {
            self::assertContains($attendu, $etats, $attendu);
        }
    }

    // US-063 : le projet PRJ-001 de Camille a un reste à faire par profil (dont des profils non couverts), les autres un reste « non ventilé » ; le total ne change pas.
    public function testLeJeuFictifVentileLeResteAFaireDeUnProjetParProfil(): void
    {
        $this->charger();
        $connexion = self::getContainer()->get(Connection::class);
        $confronter = self::getContainer()->get(ConfronterStaffingHandler::class);
        $projet = $connexion->fetchOne("SELECT id FROM projet WHERE code = 'PRJ-001'");
        $autre = $connexion->fetchOne("SELECT id FROM projet WHERE code = 'PRJ-002'");

        $parProfil = $confronter(\is_string($projet) ? $projet : '')->parProfil;
        $global = $confronter(\is_string($projet) ? $projet : '');

        self::assertGreaterThanOrEqual(3, \count($parProfil->lignesAvecResteAFaire()));
        self::assertSame(0, $parProfil->nonVentile);
        self::assertSame($global->ecart?->resteAFaireTexte(), $parProfil->total?->ecart?->resteAFaireTexte(), 'La ventilation ne change pas le reste à faire du projet.');
        $etats = array_map(static fn($l): bool => $l->fin?->estCouverte() ?? true, $parProfil->lignesAvecResteAFaire());
        self::assertContains(false, $etats, 'Au moins un profil est non couvert.');
        $nonVentile = $confronter(\is_string($autre) ? $autre : '')->parProfil;
        self::assertGreaterThan(0, $nonVentile->nonVentile);
        self::assertSame([], $nonVentile->lignesAvecResteAFaire());
    }

    // US-062 : le détail des temps de PRJ-001 a huit semaines de temps de plusieurs personnes et profils, et une semaine d'affectation ferme sans temps.
    public function testLeJeuFictifDonneDesTempsSurHuitSemainesEtUneSemaineNonSaisie(): void
    {
        $this->charger();
        $connexion = self::getContainer()->get(Connection::class);
        $projet = $connexion->fetchOne("SELECT id FROM projet WHERE code = 'PRJ-001'");

        $vue = self::getContainer()->get(ConsulterTempsHandler::class)(new ConsulterTemps(\is_string($projet) ? $projet : '', 'personne'));
        $parProfil = self::getContainer()->get(ConsulterTempsHandler::class)(new ConsulterTemps(\is_string($projet) ? $projet : '', 'profil'));

        self::assertCount(8, $vue->detail->semaines);
        self::assertGreaterThanOrEqual(2, \count($vue->detail->lignes));
        self::assertGreaterThanOrEqual(2, \count($parProfil->detail->lignes));
        self::assertSame(1, array_sum($vue->detail->signalements), 'Une seule semaine non saisie est visible à la démonstration.');
        self::assertSame($vue->detail->totalGeneral, $parProfil->detail->totalGeneral);
    }

    // Décision du PO du 02/01/2027 : les affectations passées suivent les temps saisis ; seule une poignée d'écarts volontaires de chaque sorte reste (maquette Ecarts-sources : 5 planifiés sans temps, 3 temps sans affectation).
    public function testLesAffectationsDuJeuFictifSuiventLesTempsEtNeLaissentQueQuelquesEcartsVolontaires(): void
    {
        $this->charger();

        $ecarts = self::getContainer()->get(ConsulterEcartsSourcesHandler::class)(new ConsulterEcartsSources());

        self::assertCount(5, $ecarts->planifiesSansTemps, 'Planifié sans temps.');
        self::assertCount(3, $ecarts->tempsSansAffectation, 'Temps sans affectation.');
    }

    public function testRechargerLeJeuNeDuppliquePasLesAffectationsPassees(): void
    {
        $this->charger();
        $connexion = self::getContainer()->get(Connection::class);
        $avant = $connexion->fetchOne('SELECT COUNT(*) FROM affectation');

        $this->charger(sources: false);

        self::assertSame($avant, $connexion->fetchOne('SELECT COUNT(*) FROM affectation'));
    }

    private function charger(bool $sources = true): void
    {
        $manager = self::getContainer()->get(EntityManagerInterface::class);
        if ($sources) {
            (new SourcesFixtures())->load($manager);
        }
        $jeu = self::getContainer()->get(JeuFictifFixtures::class);
        $jeu->load($manager);
    }
}
