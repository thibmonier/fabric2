<?php

declare(strict_types=1);

namespace App\Tests\Unit\Projet\Application;

use App\Projet\Application\AjouterNote\AjouterNote;
use App\Projet\Application\AjouterNote\AjouterNoteHandler;
use App\Projet\Application\FilNotes\FilNotes;
use App\Projet\Application\FilNotes\FilNotesHandler;
use App\Projet\Domain\ChampsInvalides;
use App\Projet\Domain\TypeNote;
use App\Tests\Support\Integration\HorlogeFixe;
use App\Tests\Support\Projet\NotesEnMemoire;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

// US-014 : note enregistrée (CA-1), recherche (CA-2), filtre par type (CA-3), note vide refusée (CA-4).
final class NotesHandlersTest extends TestCase
{
    private const string PROJET = '0194f1c2-0001-7000-8000-000000000001';

    private NotesEnMemoire $base;
    private HorlogeFixe $horloge;

    protected function setUp(): void
    {
        $this->base = new NotesEnMemoire();
        $this->horloge = new HorlogeFixe(new \DateTimeImmutable('2026-12-28T10:00:00+01:00'));
    }

    public function testUneDecisionEstDateeAttribueeEtClassee(): void
    {
        $note = $this->ajouter('decision', 'Recette maintenue au 05/02', 'dominique-dp');

        self::assertSame(TypeNote::Decision, $note->type);
        self::assertSame('dominique-dp', $note->auteur);
        self::assertEquals($this->horloge->instant, $note->creeLe);
        self::assertSame(self::PROJET, $note->projetId);
        self::assertSame([$note], $this->base->notes);
    }

    #[DataProvider('contenusVides')]
    public function testUnContenuVideEstRefuseSurLeChampSansRienEnregistrer(string $contenu): void
    {
        try {
            $this->ajouter('note', $contenu);
            self::fail('Une note vide doit être refusée.');
        } catch (ChampsInvalides $erreur) {
            self::assertArrayHasKey('contenu', $erreur->erreurs);
        }
        self::assertSame([], $this->base->notes);
    }

    /** @return iterable<string, array{string}> */
    public static function contenusVides(): iterable
    {
        yield 'vide' => [''];
        yield 'espaces' => ["  \n\t "];
    }

    public function testUnContenuTropLongEstRefuse(): void
    {
        $this->expectException(ChampsInvalides::class);

        $this->ajouter('note', str_repeat('a', AjouterNoteHandler::CONTENU_MAX + 1));
    }

    public function testUnTypeInconnuEstRefuseSurLeChamp(): void
    {
        try {
            $this->ajouter('rumeur', 'Bruit de couloir');
            self::fail('Un type inconnu doit être refusé.');
        } catch (ChampsInvalides $erreur) {
            self::assertSame(['type'], array_keys($erreur->erreurs));
        }
    }

    public function testToutesLesErreursSontRenduesEnsemble(): void
    {
        try {
            $this->ajouter('rumeur', '');
            self::fail('Refus attendu.');
        } catch (ChampsInvalides $erreur) {
            self::assertEqualsCanonicalizing(['type', 'contenu'], array_keys($erreur->erreurs));
        }
    }

    public function testUneActionPorteUnResponsableEtUneEcheanceFacultative(): void
    {
        $avec = $this->ajouter('action', 'Livrer le plan', 'camille-cp', 'camille-cp', '14/01/2027');
        $sans = $this->ajouter('action', 'Relire', 'camille-cp');

        self::assertSame('camille-cp', $avec->responsable);
        self::assertSame('2027-01-14', $avec->echeance?->format('Y-m-d'));
        self::assertNull($sans->responsable);
        self::assertNull($sans->echeance);
    }

    public function testLEcheanceAccepteLeFormatDeLApi(): void
    {
        self::assertSame('2027-01-14', $this->ajouter('action', 'Livrer', 'camille-cp', null, '2027-01-14')->echeance?->format('Y-m-d'));
    }

    #[DataProvider('echeancesInvalides')]
    public function testUneEcheanceInvalideEstRefuseeSurLeChamp(string $echeance): void
    {
        try {
            $this->ajouter('action', 'Livrer', 'camille-cp', null, $echeance);
            self::fail('Échéance refusée.');
        } catch (ChampsInvalides $erreur) {
            self::assertSame(['echeance'], array_keys($erreur->erreurs));
        }
    }

    /** @return iterable<string, array{string}> */
    public static function echeancesInvalides(): iterable
    {
        yield 'texte' => ['bientôt'];
        yield 'jour inexistant' => ['31/02/2027'];
        yield 'année sur deux chiffres' => ['14/01/27'];
    }

    public function testUneNoteOuUneDecisionNePorteNiResponsableNiEcheance(): void
    {
        $note = $this->ajouter('decision', 'Maintenu', 'dominique-dp', 'camille-cp', '14/01/2027');

        self::assertNull($note->responsable);
        self::assertNull($note->echeance);
    }

    public function testLaRechercheNeListeQueLesNotesContenantLeMot(): void
    {
        $this->ajouter('note', 'Recette usager décalée');
        $this->ajouter('note', 'Reprise des données');
        $this->ajouter('decision', 'Pas de recette avant mars');

        $fil = $this->fil('recette');

        self::assertSame(['Pas de recette avant mars', 'Recette usager décalée'], array_map(static fn($v): string => $v->note->contenu, $fil->notes));
    }

    public function testLeFiltreParTypeNeListeQueCeType(): void
    {
        $this->ajouter('note', 'Constat');
        $this->ajouter('decision', 'Choix');
        $this->ajouter('action', 'Livrer');

        $fil = $this->fil(null, 'action');

        self::assertSame(['Livrer'], array_map(static fn($v): string => $v->note->contenu, $fil->notes));
        self::assertSame(['note' => 1, 'decision' => 1, 'action' => 1], $fil->decompte);
        self::assertSame(3, $fil->total);
    }

    public function testLeFiltreInconnuEstRefuse(): void
    {
        $this->expectException(ChampsInvalides::class);

        $this->fil(null, 'rumeur');
    }

    public function testUneRechercheVideOuDeEspacesNeFiltrePas(): void
    {
        $this->ajouter('note', 'Constat');

        self::assertCount(1, $this->fil('   ')->notes);
    }

    public function testUneActionEchueIndiqueDepuisCombienDeJours(): void
    {
        $this->ajouter('action', 'En retard', 'camille-cp', null, '24/12/2026');
        $this->ajouter('action', 'Aujourd\'hui', 'camille-cp', null, '28/12/2026');
        $this->ajouter('action', 'À venir', 'camille-cp', null, '29/12/2026');

        $echues = array_map(static fn($v): ?int => $v->echueDepuisJours, $this->fil()->notes);

        self::assertSame([null, null, 4], $echues);
    }

    private function fil(?string $recherche = null, ?string $type = null): \App\Projet\Application\FilNotes\FilDesNotes
    {
        return (new FilNotesHandler($this->base, $this->horloge))(new FilNotes(self::PROJET, $recherche, $type));
    }

    private function ajouter(string $type, string $contenu, string $auteur = 'camille-cp', ?string $responsable = null, ?string $echeance = null): \App\Projet\Domain\Note
    {
        return (new AjouterNoteHandler($this->base, $this->horloge))(new AjouterNote(self::PROJET, $type, $contenu, $auteur, $responsable, $echeance));
    }
}
