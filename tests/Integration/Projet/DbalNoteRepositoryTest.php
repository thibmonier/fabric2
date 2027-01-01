<?php

declare(strict_types=1);

namespace App\Tests\Integration\Projet;

use App\Projet\Domain\Note;
use App\Projet\Domain\NoteRepository;
use App\Projet\Domain\TypeNote;
use App\Tests\Support\HorlogeFigee;
use App\Tests\Support\Projet\BaseProjets;
use Doctrine\DBAL\Connection;
use Doctrine\DBAL\Exception\DriverException;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Zenstruck\Foundry\Test\ResetDatabase;

// US-014 : table note, recherche plein texte français (index GIN) et filtre par type, sur PostgreSQL réel.
final class DbalNoteRepositoryTest extends KernelTestCase
{
    use ResetDatabase;

    private string $projet;
    private BaseProjets $base;

    protected function setUp(): void
    {
        $this->base = new BaseProjets($this->connexion());
        $this->projet = $this->base->creerProjet();
    }

    public function testUneNoteEstRelueAvecSonAuteurSaDateEtSonType(): void
    {
        $echeance = new \DateTimeImmutable('2027-01-14');
        $this->ajouter(TypeNote::Action, 'Livrer le plan', '2026-12-28T09:12:00+01:00', 'camille-cp', $echeance);

        $notes = $this->notes()->fil($this->projet, null, null);

        self::assertCount(1, $notes);
        self::assertSame(TypeNote::Action, $notes[0]->type);
        self::assertSame('Livrer le plan', $notes[0]->contenu);
        self::assertSame('camille-cp', $notes[0]->auteur);
        self::assertSame('camille-cp', $notes[0]->responsable);
        self::assertSame('2027-01-14', $notes[0]->echeance?->format('Y-m-d'));
        self::assertSame('2026-12-28T09:12:00+01:00', $notes[0]->creeLe->setTimezone(new \DateTimeZone('+01:00'))->format('c'));
    }

    public function testLesActionsEcheesSontCellesDeLaFenetreParEcheanceCroissante(): void
    {
        $this->ajouter(TypeNote::Action, 'Trop ancienne', '2026-11-01T09:00:00+01:00', 'camille-cp', new \DateTimeImmutable('2026-11-10'));
        $this->ajouter(TypeNote::Action, 'Échue le 24', '2026-12-01T09:00:00+01:00', 'camille-cp', new \DateTimeImmutable('2026-12-24'));
        $this->ajouter(TypeNote::Action, 'Échue le 20', '2026-12-01T09:00:00+01:00', 'camille-cp', new \DateTimeImmutable('2026-12-20'));
        $this->ajouter(TypeNote::Action, 'Aujourd\'hui', '2026-12-01T09:00:00+01:00', 'camille-cp', new \DateTimeImmutable('2026-12-28'));
        $this->ajouter(TypeNote::Note, 'Pas une action', '2026-12-01T09:00:00+01:00');

        $notes = $this->notes()->actionsEchues([$this->projet], new \DateTimeImmutable('2026-12-14'), new \DateTimeImmutable('2026-12-28'));

        self::assertSame(['Échue le 20', 'Échue le 24'], array_map(static fn(Note $n): string => $n->contenu, $notes));
        self::assertSame([], $this->notes()->actionsEchues([], new \DateTimeImmutable('2026-12-14'), new \DateTimeImmutable('2026-12-28')));
    }

    public function testLaRechercheTrouveLesFormesDuMotEnFrancaisSansCasse(): void
    {
        $this->ajouter(TypeNote::Note, 'La Recette usager est décalée', '2026-12-28T09:00:00+01:00');
        $this->ajouter(TypeNote::Decision, 'Deux recettes avant la livraison', '2026-12-28T10:00:00+01:00');
        $this->ajouter(TypeNote::Note, 'Reprise des données plus longue', '2026-12-28T11:00:00+01:00');

        $trouvees = $this->notes()->fil($this->projet, 'recette', null);

        self::assertSame(['Deux recettes avant la livraison', 'La Recette usager est décalée'], array_map(static fn(Note $n): string => $n->contenu, $trouvees));
    }

    public function testUneRechercheNeCherchePasLaSyntaxeDeRequete(): void
    {
        $this->ajouter(TypeNote::Note, 'Recette usager', '2026-12-28T09:00:00+01:00');

        // plainto_tsquery lit le texte tel quel : ni `&`, ni `|`, ni `:*` ne sont interprétés, et rien ne lève.
        self::assertCount(1, $this->notes()->fil($this->projet, "recette & | ! ( ) :* '", null));
        self::assertSame([], $this->notes()->fil($this->projet, ':* ) (', null));
    }

    public function testLeFiltreParTypeEtLeDecompteSontParProjet(): void
    {
        $autre = $this->base->creerProjet('alex-cp');
        $this->ajouter(TypeNote::Note, 'Constat', '2026-12-28T09:00:00+01:00');
        $this->ajouter(TypeNote::Action, 'Livrer', '2026-12-28T10:00:00+01:00');
        $this->ajouter(TypeNote::Action, 'Relire', '2026-12-28T11:00:00+01:00');
        $this->notes()->ajouter(new Note($this->notes()->identifiantSuivant(), $autre, TypeNote::Decision, 'Ailleurs', 'alex-cp', HorlogeFigee::instant()));

        $actions = $this->notes()->fil($this->projet, null, TypeNote::Action);

        self::assertSame(['Relire', 'Livrer'], array_map(static fn(Note $n): string => $n->contenu, $actions));
        self::assertSame(['note' => 1, 'decision' => 0, 'action' => 2], $this->notes()->decompte($this->projet));
    }

    public function testLIndexPleinTexteEstUtilisePourLaRecherche(): void
    {
        $this->ajouter(TypeNote::Note, 'Recette', '2026-12-28T09:00:00+01:00');
        $this->connexion()->executeStatement('SET enable_seqscan = off');

        /** @var list<string> $plan */
        $plan = $this->connexion()->fetchFirstColumn("EXPLAIN SELECT id FROM note WHERE recherche @@ plainto_tsquery('french', 'recette')");

        self::assertStringContainsString('note_recherche_idx', implode("\n", $plan));
    }

    public function testLaBaseRefuseUnContenuVide(): void
    {
        $this->expectException(DriverException::class);

        $this->connexion()->insert('note', ['id' => '0194f1c2-0004-7000-8000-000000000001', 'projet_id' => $this->projet, 'type' => 'note', 'contenu' => ' ', 'auteur' => 'x', 'cree_le' => '2026-12-28T09:00:00+01:00']);
    }

    public function testLaBaseRefuseUnTypeInconnu(): void
    {
        $this->expectException(DriverException::class);

        $this->connexion()->insert('note', ['id' => '0194f1c2-0004-7000-8000-000000000001', 'projet_id' => $this->projet, 'type' => 'rumeur', 'contenu' => 'x', 'auteur' => 'x', 'cree_le' => '2026-12-28T09:00:00+01:00']);
    }

    private function ajouter(TypeNote $type, string $contenu, string $le, string $auteur = 'camille-cp', ?\DateTimeImmutable $echeance = null): void
    {
        $this->notes()->ajouter(new Note($this->notes()->identifiantSuivant(), $this->projet, $type, $contenu, $auteur, new \DateTimeImmutable($le), TypeNote::Action === $type ? $auteur : null, $echeance));
    }

    private function notes(): NoteRepository
    {
        /** @var NoteRepository */
        return self::getContainer()->get('test.' . NoteRepository::class);
    }

    private function connexion(): Connection
    {
        return self::getContainer()->get(Connection::class);
    }
}
