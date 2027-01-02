<?php

declare(strict_types=1);

namespace App\Tests\Integration\Integration;

use App\Acces\Domain\Role;
use App\Statistiques\Application\ActiviteQuatreSemaines\ConsulterActiviteHandler;
use App\Statistiques\Application\ChiffresBu\ChiffresBuHandler;
use App\Statistiques\Domain\NiveauCible;
use App\Statistiques\Domain\NiveauIntercontrat;
use App\Statistiques\Infrastructure\Doctrine\DbalChiffresBuLecture;
use App\Statistiques\Infrastructure\Doctrine\DbalCiblesBuRepository;
use App\Tests\Support\HorlogeFigee;
use App\Tests\Support\Integration\HorlogeFixe;
use App\Tests\Support\Statistiques\IndicateursStandard;
use App\Tests\Support\Statistiques\MasquageEnMemoire;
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

    // ADR-014 : la dernière saisie de chaque (lot, profil) ; les saisies sans profil d'un lot ventilé par profil ne comptent plus.
    private const string RESTE = "SELECT COALESCE(SUM(r.jours), 0) FROM (SELECT DISTINCT ON (r.lot_id, COALESCE(r.profil_code, '')) r.jours FROM (SELECT r.*, bool_or(r.profil_code IS NOT NULL) OVER (PARTITION BY r.lot_id) AS ventile FROM reste_a_faire r JOIN lot l ON l.id = r.lot_id WHERE l.projet_id = p.id) r WHERE r.profil_code IS NOT NULL OR NOT r.ventile ORDER BY r.lot_id, COALESCE(r.profil_code, ''), r.saisi_le DESC) r";

    private Connection $connexion;

    protected function tearDown(): void
    {
        HorlogeFigee::degeler();
        parent::tearDown();
    }

    protected function setUp(): void
    {
        // Mi-mois et en semaine : le 1er du mois le TACE du mois courant n'a pas encore de temps (« non disponible », voulu).
        HorlogeFigee::figer('2026-12-16T10:00:00+01:00');
        self::bootKernel();
        $application = new Application(self::$kernel ?? throw new \LogicException('Noyau absent.'));
        $application->setAutoExit(false);
        $code = $application->run(new ArrayInput(['command' => 'doctrine:fixtures:load', '--group' => ['jeu-fictif'], '--append' => true, '--no-interaction' => true]), new NullOutput());
        self::assertSame(0, $code);
        $this->connexion = self::getContainer()->get(Connection::class);
    }

    public function testLesChiffresDeLaBuMontrentUnChiffreSousLaCibleEtUnChiffreNonDisponible(): void
    {
        $chiffres = (new ChiffresBuHandler(new DbalChiffresBuLecture($this->connexion), new DbalCiblesBuRepository($this->connexion, new HorlogeFixe(HorlogeFigee::instant())), new MasquageEnMemoire(Role::Directeur), new HorlogeFixe(HorlogeFigee::instant()), IndicateursStandard::registre()))();
        $parCode = array_column(array_map(static fn($c): array => ['code' => $c->code, 'chiffre' => $c], $chiffres->chiffres), 'chiffre', 'code');

        self::assertSame(NiveauCible::SousLaCible, $parCode['tace']->niveau, 'Le TACE du mois est sous la cible de 85 %.');
        self::assertNotNull($parCode['ca_produit']->valeur);
        self::assertNotNull($parCode['carnet']->valeur);
        self::assertNull($parCode['ca_produit']->tendance[0]->valeur, 'Le plus ancien mois de la tendance n\'a pas de temps importé : non disponible.');
        self::assertNull($parCode['tace']->tendance[0]->valeur);
    }

    public function testChaqueProjetAUnConsommeCoherentEtUneDeriveRealiste(): void
    {
        $lignes = $this->connexion->fetchAllAssociative('SELECT p.code, (SELECT SUM(budget_jours) FROM lot WHERE projet_id = p.id) AS vendu, (SELECT COALESCE(SUM(jours), 0) FROM temps WHERE projet_id = p.id) AS consomme, (' . self::RESTE . ') AS reste FROM projet p');

        self::assertCount(12, $lignes);
        foreach ($lignes as $ligne) {
            $code = self::texte($ligne['code']);
            $vendu = self::nombre($ligne['vendu']);
            $consomme = self::nombre($ligne['consomme']);
            $part = $consomme / $vendu;
            $derive = ($consomme + self::nombre($ligne['reste']) - $vendu) / $vendu;
            self::assertGreaterThanOrEqual(0.20, $part, $code . ' : consommé trop faible');
            self::assertLessThanOrEqual(0.90, $part, $code . ' : consommé trop fort');
            self::assertGreaterThanOrEqual(-0.05, $derive, $code . ' : dérive trop basse');
            self::assertLessThanOrEqual(0.15, $derive, $code . ' : dérive trop haute');
        }
    }

    public function testLePortraitDeCamilleEtDuDirecteurRessembleAuxMaquettes(): void
    {
        $sante = "(SELECT sante_calculee FROM fait_quotidien_projet q WHERE q.projet_id = p.id AND q.sante_calculee IS NOT NULL ORDER BY q.jour DESC LIMIT 1)";
        $niveaux = fn(string $filtre): array => array_map(static fn(array $l): string => self::texte($l['sante']), $this->lignes($filtre));
        $compte = static fn(array $santes, string $niveau): int => \count(array_keys($santes, $niveau, true));
        $tous = $niveaux('SELECT ' . $sante . ' AS sante FROM projet p');
        $camille = $niveaux('SELECT ' . $sante . " AS sante FROM projet p WHERE chef_projet_code = 'camille-cp'");

        self::assertSame(1, $compte($camille, 'rouge'), 'Camille : un projet critique.');
        self::assertGreaterThanOrEqual(1, $compte($camille, 'orange'), 'Camille : au moins un projet à surveiller.');
        self::assertLessThanOrEqual(2, $compte($camille, 'orange'), 'Camille : deux projets à surveiller au plus.');
        // US-042 : Camille n'a plus de point cette semaine (démonstration du formulaire vide) ; à partir du jeudi l'alerte « point manquant » passe son projet
        // sans autre alerte à surveiller. Un projet sous contrôle n'est donc attendu que du lundi au mercredi.
        $jeudiOuApres = (int) (HorlogeFigee::relatif('now'))->format('N') >= 4;
        self::assertGreaterThanOrEqual($jeudiOuApres ? 0 : 1, $compte($camille, 'vert'), 'Camille : un projet sous contrôle.');
        self::assertGreaterThanOrEqual(2, $compte($tous, 'rouge'), 'Directeur : deux à trois projets critiques.');
        self::assertLessThanOrEqual(3, $compte($tous, 'rouge'), 'Directeur : deux à trois projets critiques.');
        self::assertGreaterThanOrEqual(2, $compte($tous, 'orange'), 'Directeur : quelques projets à surveiller.');
        // Même raison que pour Camille : jusqu'à deux projets sans point (alerte du jeudi) glissent du vert à l'orange, soit presque la moitié verte.
        self::assertGreaterThanOrEqual($compte($tous, 'rouge') + $compte($tous, 'orange') - ($jeudiOuApres ? 2 : 0), $compte($tous, 'vert'), 'Directeur : au moins la moitié des projets est verte.');
    }

    public function testLesCourbesOntHuitSemainesDHistoriqueDeTempsDeResteAFaireEtDeFaits(): void
    {
        $semaines = $this->connexion->fetchOne("SELECT MIN(n) FROM (SELECT COUNT(DISTINCT date_trunc('week', jour)) AS n FROM temps GROUP BY projet_id) t");
        self::assertGreaterThanOrEqual(10, $semaines, 'Chaque projet a du temps sur au moins dix semaines.');
        self::assertSame(0, $this->connexion->fetchOne('SELECT COUNT(*) FROM temps WHERE jour > :jour', ['jour' => HorlogeFigee::jour()]), 'Aucun temps dans le futur.');
        $saisies = $this->connexion->fetchOne("SELECT MIN(n) FROM (SELECT COUNT(DISTINCT date_trunc('week', r.saisi_le)) AS n FROM reste_a_faire r JOIN lot l ON l.id = r.lot_id GROUP BY l.projet_id) t");
        self::assertGreaterThanOrEqual(8, $saisies, 'Le reste à faire est saisi chaque semaine.');
        $jours = $this->connexion->fetchOne('SELECT MIN(n) FROM (SELECT COUNT(DISTINCT jour) AS n FROM fait_quotidien_projet GROUP BY projet_id) t');
        self::assertGreaterThanOrEqual(56, $jours, 'Huit semaines de faits quotidiens par projet.');
        self::assertSame(12, $this->connexion->fetchOne('SELECT COUNT(DISTINCT projet_id) FROM fait_quotidien_projet WHERE raf_jours IS NOT NULL'));
    }

    public function testLesJalonsEtLesEcheancesRacontentUnCalendrierVivant(): void
    {
        self::assertSame(12, $this->connexion->fetchOne('SELECT COUNT(DISTINCT projet_id) FROM jalon WHERE date_prevue > :jour', ['jour' => HorlogeFigee::jour()]), 'Chaque projet a un prochain jalon.');
        self::assertGreaterThanOrEqual(3, $this->connexion->fetchOne("SELECT COUNT(*) FROM echeance WHERE statut IN ('facturee', 'encaissee')"));
        $enRetard = $this->connexion->fetchOne("SELECT COUNT(*) FROM echeance WHERE statut = 'a_facturer' AND date_prevue < :jour", ['jour' => HorlogeFigee::jour()]);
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

    /** @return list<array<string, mixed>> */
    private function lignes(string $sql): array
    {
        return $this->connexion->fetchAllAssociative($sql);
    }

    private static function texte(mixed $valeur): string
    {
        return \is_string($valeur) ? $valeur : throw new \UnexpectedValueException('Texte attendu.');
    }

    private static function nombre(mixed $valeur): float
    {
        return is_numeric($valeur) ? (float) $valeur : throw new \UnexpectedValueException('Nombre attendu.');
    }
}
