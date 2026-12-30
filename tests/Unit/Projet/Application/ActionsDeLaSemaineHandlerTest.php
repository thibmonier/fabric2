<?php

declare(strict_types=1);

namespace App\Tests\Unit\Projet\Application;

use App\Projet\Application\ActionsSemaine\ActionsDeLaSemaineHandler;
use App\Projet\Domain\Axe;
use App\Projet\Domain\Cotation;
use App\Projet\Domain\Cotations;
use App\Projet\Domain\Note;
use App\Projet\Domain\PointHebdo;
use App\Projet\Domain\ProjetConsomme;
use App\Projet\Domain\Statut;
use App\Projet\Domain\StatutGlobal;
use App\Projet\Domain\TypeNote;
use App\Tests\Support\Integration\HorlogeFixe;
use App\Tests\Support\Projet\NotesEnMemoire;
use App\Tests\Support\Projet\PointsHebdoEnMemoire;
use PHPUnit\Framework\TestCase;

// Accueil du chef de projet, « À faire cette semaine » : les points hebdomadaires à remplir et les actions des notes échues. Horloge fixe : lundi 28/12/2026.
final class ActionsDeLaSemaineHandlerTest extends TestCase
{
    private NotesEnMemoire $notes;
    private PointsHebdoEnMemoire $points;
    /** @var list<ProjetConsomme> */
    private array $projets;

    protected function setUp(): void
    {
        $this->notes = new NotesEnMemoire();
        $this->points = new PointsHebdoEnMemoire();
        $this->projets = [$this->projet('a', 'Alpha'), $this->projet('b', 'Bravo'), $this->projet('c', 'Charlie')];
    }

    public function testLesProjetsSansPointCetteSemaineSontAFaire(): void
    {
        $this->points->ajouter($this->point('b', '2026-12-28'));
        $this->points->ajouter($this->point('c', '2026-12-21'));

        $actions = $this->handler()($this->projets);

        self::assertSame(['a', 'c'], array_map(static fn(ProjetConsomme $p): string => $p->id, $actions->pointsARemplir));
    }

    public function testToutEstFaitQuandChaqueProjetAUnPoint(): void
    {
        foreach (['a', 'b', 'c'] as $id) {
            $this->points->ajouter($this->point($id, '2026-12-28'));
        }

        $actions = $this->handler()($this->projets);

        self::assertSame([], $actions->pointsARemplir);
        self::assertTrue($actions->estVide());
    }

    public function testLesActionsEcheesDesQuatorzeDerniersJoursSontProposeesLaPlusAncienneEnPremier(): void
    {
        $this->notes->ajouter($this->note('n1', 'a', TypeNote::Action, '2026-12-20'));
        $this->notes->ajouter($this->note('n2', 'b', TypeNote::Action, '2026-12-27'));
        $this->notes->ajouter($this->note('n3', 'a', TypeNote::Action, '2026-12-28'));
        $this->notes->ajouter($this->note('n4', 'a', TypeNote::Action, '2026-11-01'));
        $this->notes->ajouter($this->note('n5', 'a', TypeNote::Note, '2026-12-25'));
        $this->notes->ajouter($this->note('n6', 'z', TypeNote::Action, '2026-12-25'));
        foreach (['a', 'b', 'c'] as $id) {
            $this->points->ajouter($this->point($id, '2026-12-28'));
        }

        $actions = $this->handler()($this->projets);

        self::assertSame(['n1', 'n2'], array_map(static fn($e): string => $e->note->id, $actions->actionsEchues));
        self::assertSame(['Alpha', 'Bravo'], array_map(static fn($e): string => $e->projetNom, $actions->actionsEchues));
        self::assertFalse($actions->estVide());
    }

    public function testSansProjetRienNEstAFaire(): void
    {
        self::assertTrue($this->handler()([])->estVide());
    }

    private function handler(): ActionsDeLaSemaineHandler
    {
        return new ActionsDeLaSemaineHandler($this->notes, $this->points, new HorlogeFixe());
    }

    private function projet(string $id, string $nom): ProjetConsomme
    {
        return new ProjetConsomme($id, strtoupper($id), $nom, 'Client', 'forfait', 'camille-cp', '10.00');
    }

    private function note(string $id, string $projet, TypeNote $type, string $echeance): Note
    {
        return new Note($id, $projet, $type, 'Valider le périmètre', 'camille-cp', new \DateTimeImmutable('2026-12-01T09:00:00+01:00'), 'camille-cp', new \DateTimeImmutable($echeance));
    }

    private function point(string $projetId, string $lundi): PointHebdo
    {
        $lundi = new \DateTimeImmutable($lundi);
        $cotations = Cotations::depuis(array_map(static fn(Axe $axe): Cotation => Cotation::depuis($axe->value, 'vert', 'stable'), Axe::cases()));

        return new PointHebdo('pt-' . $projetId . $lundi->format('md'), $projetId, $lundi, 'RAS', StatutGlobal::releve(Statut::Vert, Statut::Vert, null), $cotations, null, null, null, null, 'camille-cp', $lundi);
    }
}
