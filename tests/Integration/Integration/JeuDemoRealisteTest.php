<?php

declare(strict_types=1);

namespace App\Tests\Integration\Integration;

use App\Statistiques\Application\ActiviteQuatreSemaines\ConsulterActiviteHandler;
use App\Statistiques\Domain\NiveauIntercontrat;
use Doctrine\DBAL\Connection;
use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Console\Input\ArrayInput;
use Symfony\Component\Console\Output\NullOutput;
use Zenstruck\Foundry\Test\ResetDatabase;

// Jeu fictif réaliste (démonstration) : un portrait proche des maquettes, des courbes qui ont une histoire et un staffing plausible,
// quel que soit le jour du chargement (toutes les dates du jeu sont relatives à l'horloge).
final class JeuDemoRealisteTest extends KernelTestCase
{
    use ResetDatabase;

    private const string RESTE = "SELECT COALESCE(SUM(r.jours), 0) FROM (SELECT DISTINCT ON (r.lot_id, COALESCE(r.profil_code, '')) r.jours FROM reste_a_faire r JOIN lot l ON l.id = r.lot_id WHERE l.projet_id = p.id ORDER BY r.lot_id, COALESCE(r.profil_code, ''), r.saisi_le DESC) r";

    private Connection $connexion;

    protected function setUp(): void
    {
        self::bootKernel();
        $application = new Application(self::$kernel ?? throw new \LogicException('Noyau absent.'));
        $application->setAutoExit(false);
        $code = $application->run(new ArrayInput(['command' => 'doctrine:fixtures:load', '--group' => ['jeu-fictif'], '--append' => true, '--no-interaction' => true]), new NullOutput());
        self::assertSame(0, $code);
        $this->connexion = self::getContainer()->get(Connection::class);
    }

    public function testChaqueProjetAUnConsommeCoherentEtUneDeriveRealiste(): void
    {
        $lignes = $this->connexion->fetchAllAssociative('SELECT p.code, (SELECT SUM(budget_jours) FROM lot WHERE projet_id = p.id) AS vendu, (SELECT COALESCE(SUM(jours), 0) FROM temps WHERE projet_id = p.id) AS consomme, (' . self::RESTE . ') AS reste FROM projet p');

        self::assertCount(12, $lignes);
        foreach ($lignes as $ligne) {
            $vendu = (float) $ligne['vendu'];
            $part = (float) $ligne['consomme'] / $vendu;
            $derive = ((float) $ligne['consomme'] + (float) $ligne['reste'] - $vendu) / $vendu;
            self::assertGreaterThanOrEqual(0.20, $part, $ligne['code'] . ' : consommé trop faible');
            self::assertLessThanOrEqual(0.90, $part, $ligne['code'] . ' : consommé trop fort');
            self::assertGreaterThanOrEqual(-0.05, $derive, $ligne['code'] . ' : dérive trop basse');
            self::assertLessThanOrEqual(0.15, $derive, $ligne['code'] . ' : dérive trop haute');
        }
    }

    public function testLePortraitDeCamilleEtDuDirecteurRessembleAuxMaquettes(): void
    {
        $sante = "(SELECT sante_calculee FROM fait_quotidien_projet q WHERE q.projet_id = p.id AND q.sante_calculee IS NOT NULL ORDER BY q.jour DESC LIMIT 1)";
        $parNiveau = static fn(array $lignes): array => array_count_values(array_column($lignes, 'sante'));
        $tous = $parNiveau($this->connexion->fetchAllAssociative("SELECT $sante AS sante FROM projet p"));
        $camille = $parNiveau($this->connexion->fetchAllAssociative("SELECT $sante AS sante FROM projet p WHERE chef_projet_code = 'camille-cp'"));

        self::assertSame(1, $camille['rouge'] ?? 0, 'Camille : un projet critique.');
        self::assertGreaterThanOrEqual(1, $camille['orange'] ?? 0, 'Camille : au moins un projet à surveiller.');
        self::assertLessThanOrEqual(2, $camille['orange'] ?? 0, 'Camille : deux projets à surveiller au plus.');
        self::assertGreaterThanOrEqual(1, $camille['vert'] ?? 0, 'Camille : un projet sous contrôle.');
        self::assertGreaterThanOrEqual(2, $tous['rouge'] ?? 0, 'Directeur : deux à trois projets critiques.');
        self::assertLessThanOrEqual(3, $tous['rouge'] ?? 0, 'Directeur : deux à trois projets critiques.');
        self::assertGreaterThanOrEqual(2, $tous['orange'] ?? 0, 'Directeur : quelques projets à surveiller.');
        self::assertGreaterThanOrEqual($tous['rouge'] + $tous['orange'], $tous['vert'] ?? 0, 'Directeur : au moins la moitié des projets est verte.');
    }

    public function testLesCourbesOntHuitSemainesDHistoriqueDeTempsDeResteAFaireEtDeFaits(): void
    {
        $semaines = $this->connexion->fetchOne("SELECT MIN(n) FROM (SELECT COUNT(DISTINCT date_trunc('week', jour)) AS n FROM temps GROUP BY projet_id) t");
        self::assertGreaterThanOrEqual(10, $semaines, 'Chaque projet a du temps sur au moins dix semaines.');
        self::assertSame(0, $this->connexion->fetchOne('SELECT COUNT(*) FROM temps WHERE jour > CURRENT_DATE'), 'Aucun temps dans le futur.');
        $saisies = $this->connexion->fetchOne("SELECT MIN(n) FROM (SELECT COUNT(DISTINCT date_trunc('week', r.saisi_le)) AS n FROM reste_a_faire r JOIN lot l ON l.id = r.lot_id GROUP BY l.projet_id) t");
        self::assertGreaterThanOrEqual(8, $saisies, 'Le reste à faire est saisi chaque semaine.');
        $jours = $this->connexion->fetchOne('SELECT MIN(n) FROM (SELECT COUNT(DISTINCT jour) AS n FROM fait_quotidien_projet GROUP BY projet_id) t');
        self::assertGreaterThanOrEqual(56, $jours, 'Huit semaines de faits quotidiens par projet.');
        self::assertSame(12, $this->connexion->fetchOne('SELECT COUNT(DISTINCT projet_id) FROM fait_quotidien_projet WHERE raf_jours IS NOT NULL'));
    }

    public function testLesJalonsEtLesEcheancesRacontentUnCalendrierVivant(): void
    {
        self::assertSame(12, $this->connexion->fetchOne('SELECT COUNT(DISTINCT projet_id) FROM jalon WHERE date_prevue > CURRENT_DATE'), 'Chaque projet a un prochain jalon.');
        self::assertGreaterThanOrEqual(3, $this->connexion->fetchOne("SELECT COUNT(*) FROM echeance WHERE statut IN ('facturee', 'encaissee')"));
        $enRetard = $this->connexion->fetchOne("SELECT COUNT(*) FROM echeance WHERE statut = 'a_facturer' AND date_prevue < CURRENT_DATE");
        self::assertGreaterThanOrEqual(1, $enRetard);
        self::assertLessThanOrEqual(2, $enRetard);
    }

    public function testLeStaffingDesHuitProchainesSemainesDonneUnIntercontratPlausible(): void
    {
        $activite = (self::getContainer()->get(ConsulterActiviteHandler::class))(8);

        self::assertTrue($activite->staffingConnu());
        $moyenne = $activite->moyenne();
        self::assertNotNull($moyenne);
        self::assertLessThan(15.0, (float) $moyenne->pourcentage->enTexte(), 'Intercontrat moyen sous le seuil critique.');
        self::assertSame(1, \count(array_filter($activite->semaines, static fn($s): bool => NiveauIntercontrat::Orange === $s->niveau)), 'Une semaine orange.');
        self::assertSame([], array_filter($activite->semaines, static fn($s): bool => NiveauIntercontrat::Rouge === $s->niveau), 'Aucune semaine critique.');
    }
}
