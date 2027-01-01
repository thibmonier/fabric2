<?php

declare(strict_types=1);

namespace App\Tests\Unit\Projet\Application;

use App\Projet\Application\Accueil\ProchainesEcheancesHandler;
use App\Projet\Domain\Axe;
use App\Projet\Domain\Cotation;
use App\Projet\Domain\Cotations;
use App\Projet\Domain\EcheanceAVenir;
use App\Projet\Domain\Note;
use App\Projet\Domain\PointHebdo;
use App\Projet\Domain\ProjetConsomme;
use App\Projet\Domain\Statut;
use App\Projet\Domain\StatutGlobal;
use App\Projet\Domain\TypeEcheance;
use App\Projet\Domain\TypeNote;
use App\Tests\Support\Integration\HorlogeFixe;
use App\Tests\Support\Projet\EcheancesAVenirEnMemoire;
use App\Tests\Support\Projet\NotesEnMemoire;
use App\Tests\Support\Projet\PointsHebdoEnMemoire;
use PHPUnit\Framework\TestCase;

// US-055 CA-1, CA-3, CA-5 : les cinq prochaines échéances des 30 jours (jalons, facturation, actions, point hebdomadaire), triées par date. Horloge : lundi 28/12/2026, 10:00 à Paris.
final class ProchainesEcheancesHandlerTest extends TestCase
{
    private EcheancesAVenirEnMemoire $repos;
    private NotesEnMemoire $notes;
    private PointsHebdoEnMemoire $points;
    /** @var list<ProjetConsomme> */
    private array $projets;

    protected function setUp(): void
    {
        $this->repos = new EcheancesAVenirEnMemoire();
        $this->notes = new NotesEnMemoire();
        $this->points = new PointsHebdoEnMemoire();
        $this->projets = [$this->projet('a', 'Alpha'), $this->projet('b', 'Bravo')];
        // Un point déjà fait cette semaine : seul le point de l'autre projet reste à faire dans les cas qui l'exigent.
        $this->points->ajouter($this->point('a', '2026-12-28'));
        $this->points->ajouter($this->point('b', '2026-12-28'));
    }

    public function testTroisEcheancesSontListeesParDateAvecLeurProjet(): void
    {
        $this->repos->avec(
            new EcheanceAVenir(TypeEcheance::Facturation, new \DateTimeImmutable('2027-01-15'), 'b', 'Bravo', 'Facture de la recette'),
            new EcheanceAVenir(TypeEcheance::Jalon, new \DateTimeImmutable('2027-01-05'), 'a', 'Alpha', 'Mise en production'),
        );
        $this->notes->ajouter($this->action('a', 'Valider le périmètre', '2027-01-10'));

        $echeances = $this->handler()($this->projets)->echeances;

        self::assertSame(
            [['2027-01-05', TypeEcheance::Jalon, 'Alpha'], ['2027-01-10', TypeEcheance::Action, 'Alpha'], ['2027-01-15', TypeEcheance::Facturation, 'Bravo']],
            array_map(static fn(EcheanceAVenir $e): array => [$e->date->format('Y-m-d'), $e->type, $e->projetNom], $echeances),
        );
        self::assertSame('Valider le périmètre', $echeances[1]->libelle);
    }

    public function testCinqEcheancesAuPlusLesPlusProchesDAbord(): void
    {
        foreach (range(1, 7) as $jour) {
            $this->repos->avec(new EcheanceAVenir(TypeEcheance::Jalon, new \DateTimeImmutable('2027-01-' . sprintf('%02d', $jour + 3)), 'a', 'Alpha', 'Jalon ' . $jour));
        }

        $echeances = $this->handler()($this->projets)->echeances;

        self::assertSame(['Jalon 1', 'Jalon 2', 'Jalon 3', 'Jalon 4', 'Jalon 5'], array_map(static fn(EcheanceAVenir $e): string => $e->libelle, $echeances));
    }

    public function testLaFenetreVa_D_AujourdHuiAuTrentiemeJourInclus(): void
    {
        $this->repos->avec(
            new EcheanceAVenir(TypeEcheance::Jalon, new \DateTimeImmutable('2026-12-27'), 'a', 'Alpha', 'Hier'),
            new EcheanceAVenir(TypeEcheance::Jalon, new \DateTimeImmutable('2026-12-28'), 'a', 'Alpha', 'Aujourd\'hui'),
            new EcheanceAVenir(TypeEcheance::Jalon, new \DateTimeImmutable('2027-01-27'), 'a', 'Alpha', 'Trentième jour'),
            new EcheanceAVenir(TypeEcheance::Jalon, new \DateTimeImmutable('2027-01-28'), 'a', 'Alpha', 'Trente et unième'),
        );
        $this->notes->ajouter($this->action('a', 'Action à 31 jours', '2027-01-28'));

        $libelles = array_map(static fn(EcheanceAVenir $e): string => $e->libelle, $this->handler()($this->projets)->echeances);

        self::assertSame(['Aujourd\'hui', 'Trentième jour'], $libelles);
    }

    public function testAucuneEcheanceDonneUneListeVide(): void
    {
        self::assertSame([], $this->handler()($this->projets)->echeances);
    }

    public function testSansProjetAucuneRequeteNEstFaite(): void
    {
        self::assertSame([], $this->handler()([])->echeances);
        self::assertSame(0, $this->repos->appels);
    }

    public function testUnPointHebdomadaireManquantEstUneEcheanceAuJeudiDeLaSemaine(): void
    {
        $this->points = new PointsHebdoEnMemoire();
        $this->points->ajouter($this->point('b', '2026-12-28'));

        $echeances = $this->handler()($this->projets)->echeances;

        self::assertCount(1, $echeances);
        self::assertSame([TypeEcheance::PointHebdo, '2026-12-31', 'Alpha'], [$echeances[0]->type, $echeances[0]->date->format('Y-m-d'), $echeances[0]->projetNom]);
    }

    public function testUnPointManquantApresLeJeudiEstAFaireAujourdHui(): void
    {
        $this->points = new PointsHebdoEnMemoire();

        $echeances = $this->handler(new \DateTimeImmutable('2027-01-01T10:00:00+01:00'))([$this->projets[0]])->echeances;

        self::assertSame([TypeEcheance::PointHebdo, '2027-01-01'], [$echeances[0]->type, $echeances[0]->date->format('Y-m-d')]);
    }

    public function testLeDirecteurNVoitQueLesJalonsEtLesFacturationsDuPortefeuille(): void
    {
        $this->points = new PointsHebdoEnMemoire();
        $this->repos->avec(new EcheanceAVenir(TypeEcheance::Facturation, new \DateTimeImmutable('2027-01-15'), 'b', 'Bravo', 'Facture'));
        $this->notes->ajouter($this->action('a', 'Action', '2027-01-10'));

        $echeances = $this->handler()($this->projets, true)->echeances;

        self::assertSame([TypeEcheance::Facturation], array_map(static fn(EcheanceAVenir $e): TypeEcheance => $e->type, $echeances));
    }

    public function testLesEcheancesDesAutresProjetsSontIgnorees(): void
    {
        $this->repos->avec(new EcheanceAVenir(TypeEcheance::Jalon, new \DateTimeImmutable('2027-01-05'), 'autre', 'Autre', 'Jalon d\'un autre'));

        self::assertSame([], $this->handler()($this->projets)->echeances);
    }

    private function handler(?\DateTimeImmutable $maintenant = null): ProchainesEcheancesHandler
    {
        return new ProchainesEcheancesHandler($this->repos, $this->notes, $this->points, new HorlogeFixe($maintenant ?? new \DateTimeImmutable('2026-12-28T10:00:00+01:00')));
    }

    private function projet(string $id, string $nom): ProjetConsomme
    {
        return new ProjetConsomme($id, strtoupper($id), $nom, 'Client', 'forfait', 'camille-cp', '0.00');
    }

    private function action(string $projet, string $contenu, string $echeance): Note
    {
        return new Note('n-' . $contenu, $projet, TypeNote::Action, $contenu, 'camille-cp', new \DateTimeImmutable('2026-12-20T09:00:00+01:00'), 'camille-cp', new \DateTimeImmutable($echeance));
    }

    private function point(string $projet, string $semaine): PointHebdo
    {
        $lundi = new \DateTimeImmutable($semaine);
        $cotations = Cotations::depuis(array_map(static fn(Axe $axe): Cotation => Cotation::depuis($axe->value, 'vert', 'stable'), Axe::cases()));

        return new PointHebdo('pt-' . $projet . $semaine, $projet, $lundi, null, StatutGlobal::releve(Statut::Vert, Statut::Vert, null), $cotations, null, '10.00', null, null, 'camille-cp', $lundi);
    }
}
