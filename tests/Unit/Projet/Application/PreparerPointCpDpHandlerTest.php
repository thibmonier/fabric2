<?php

declare(strict_types=1);

namespace App\Tests\Unit\Projet\Application;

use App\Projet\Application\PreparerPoint\PreparerPointCpDp;
use App\Projet\Application\PreparerPoint\PreparerPointCpDpHandler;
use App\Projet\Domain\GraviteRisque;
use App\Projet\Domain\Ia\FournisseurIndisponible;
use App\Projet\Domain\Ia\IaDesactivee;
use App\Projet\Domain\Ia\PlafondIaAtteint;
use App\Projet\Domain\Note;
use App\Projet\Domain\ProjetConsomme;
use App\Projet\Domain\ProjetInconnu;
use App\Projet\Domain\Risque;
use App\Projet\Domain\StatutRisque;
use App\Projet\Domain\TypeNote;
use App\Tests\Support\Integration\HorlogeFixe;
use App\Tests\Support\Projet\IaEnMemoire;
use App\Tests\Support\Projet\JournalPsrEnMemoire;
use App\Tests\Support\Projet\LectureEnMemoire;
use App\Tests\Support\Projet\NotesEnMemoire;
use App\Tests\Support\Projet\RisquesEnMemoire;
use PHPUnit\Framework\TestCase;

// US-070 : CA-1 (éléments sourcés), CA-2 (rejet sans contenu), CA-3 (simulation), CA-4 (pseudonymes, plafond), CA-5 (fonction coupée, plafond).
final class PreparerPointCpDpHandlerTest extends TestCase
{
    private IaEnMemoire $ia;
    private NotesEnMemoire $notes;
    private RisquesEnMemoire $risques;
    private JournalPsrEnMemoire $journal;
    private PreparerPointCpDpHandler $handler;

    protected function setUp(): void
    {
        $this->ia = new IaEnMemoire();
        $this->ia->personnes = ['Alice Martin' => 'COL1'];
        $this->notes = new NotesEnMemoire();
        $this->risques = new RisquesEnMemoire();
        $this->journal = new JournalPsrEnMemoire();
        $projets = new LectureEnMemoire([new ProjetConsomme('p-1', 'ATL', 'Atlas Refonte', 'Banque Horizon', 'forfait', 'camille-cp', '10.00')]);
        $horloge = new HorlogeFixe(new \DateTimeImmutable('2026-12-16T10:00:00+01:00'));
        $this->handler = new PreparerPointCpDpHandler($this->ia, $this->ia, $this->ia, $this->ia, $projets, $this->notes, $this->risques, $horloge, $this->journal);
    }

    public function testChaqueElementRenvoieASaNoteOuASonRisque(): void
    {
        $this->donnees();
        $this->ia->reponsePreparation = '[{"type":"decision","texte":"Trancher","source":"N1"},{"type":"risque","texte":"Suivre","source":"R1"}]';

        $preparation = ($this->handler)(new PreparerPointCpDp('dominique-dp', 'p-1'));

        self::assertCount(2, $preparation->elements);
        self::assertSame(['note', 'risque'], array_map(static fn($e) => $e->source->type->value, $preparation->elements));
        self::assertSame(0, $preparation->ecartes);
    }

    public function testLesNotesRecentesDe4SemainesSeulementPartent(): void
    {
        $this->notes->ajouter(new Note('n-ancienne', 'p-1', TypeNote::Note, 'Trop ancienne', 'c', new \DateTimeImmutable('2026-11-10')));
        $this->notes->ajouter(new Note('n-recente', 'p-1', TypeNote::Note, 'Récente', 'c', new \DateTimeImmutable('2026-12-10')));
        $this->notes->ajouter(new Note('n-autre', 'p-2', TypeNote::Note, 'Autre projet', 'c', new \DateTimeImmutable('2026-12-10')));

        ($this->handler)(new PreparerPointCpDp('dominique-dp', 'p-1'));

        $envoye = $this->ia->preparationsRecues[0]->donnees;
        self::assertStringContainsString('Récente', $envoye);
        self::assertStringNotContainsString('Trop ancienne', $envoye);
        self::assertStringNotContainsString('Autre projet', $envoye);
    }

    public function testLesNomsDePersonnesDeProjetEtDeClientSontPseudonymises(): void
    {
        $this->notes->ajouter(new Note('n-1', 'p-1', TypeNote::Note, 'Alice Martin chez Banque Horizon sur Atlas Refonte, 12 jours', 'c', new \DateTimeImmutable('2026-12-10')));

        ($this->handler)(new PreparerPointCpDp('dominique-dp', 'p-1'));

        $envoye = $this->ia->preparationsRecues[0]->donnees;
        self::assertStringContainsString('COL1', $envoye);
        foreach (['Alice', 'Martin', 'Horizon', 'Banque', 'Atlas', 'Refonte', '12'] as $interdit) {
            self::assertStringNotContainsString($interdit, $envoye);
        }
    }

    // Décision du PO du 02/01/2027 : l'écran, l'API et la note publiée montrent les vrais noms, pas les codes envoyés à l'IA.
    public function testLesCodesDeLaReponseSontRestituesEnVraisNoms(): void
    {
        $this->notes->ajouter(new Note('n-1', 'p-1', TypeNote::Note, 'Alice Martin chez Banque Horizon', 'c', new \DateTimeImmutable('2026-12-10')));
        $this->ia->reponsePreparation = '[{"type":"point","texte":"COL1 doit relancer CLIENT sur PROJET sous [nombre] jours","source":"N1"}]';

        $preparation = ($this->handler)(new PreparerPointCpDp('dominique-dp', 'p-1'));

        self::assertSame('Alice Martin doit relancer Banque Horizon sur Atlas Refonte sous [nombre] jours', $preparation->elements[0]->texte);
    }

    public function testUnElementSansSourceEstEcarteCompteEtJournaliseSansContenu(): void
    {
        $this->donnees();
        $this->ia->reponsePreparation = '[{"type":"decision","texte":"Secret de la note","source":"N9"},{"type":"risque","texte":"Suivre","source":"R1"}]';

        $preparation = ($this->handler)(new PreparerPointCpDp('dominique-dp', 'p-1'));

        self::assertCount(1, $preparation->elements);
        self::assertSame(1, $preparation->ecartes);
        self::assertCount(1, $this->journal->lignes);
        self::assertSame('warning', $this->journal->lignes[0][0]);
        self::assertSame(['projet' => 'p-1', 'ecartes' => 1], $this->journal->lignes[0][2]);
        self::assertStringNotContainsString('Secret', json_encode($this->journal->lignes, \JSON_THROW_ON_ERROR));
        self::assertStringNotContainsString('Choisir', json_encode($this->journal->lignes, \JSON_THROW_ON_ERROR));
    }

    public function testLAdaptateurSimuleMarqueLaPreparationCommeSimulation(): void
    {
        $this->donnees();

        self::assertTrue(($this->handler)(new PreparerPointCpDp('dominique-dp', 'p-1'))->simulation);
        $this->ia->simulee = false;
        self::assertFalse(($this->handler)(new PreparerPointCpDp('dominique-dp', 'p-1'))->simulation);
    }

    public function testLeJournalNeGardeAucunContenuEtLaLigneEstReserveeAvantLAppel(): void
    {
        $this->donnees();

        ($this->handler)(new PreparerPointCpDp('dominique-dp', 'p-1'));

        self::assertSame(['profil', 'appeleLe', 'tailleEntree', 'dureeMs', 'resultat'], array_keys($this->ia->appels[0]));
        self::assertSame('dominique-dp', $this->ia->appels[0]['profil']);
        self::assertSame('ok', $this->ia->appels[0]['resultat']);
        self::assertSame(1, $this->ia->entreesPendantAppel);
        self::assertSame([], $this->journal->lignes);
    }

    public function testSansSourceAucunAppelNiLigneDeJournal(): void
    {
        $preparation = ($this->handler)(new PreparerPointCpDp('dominique-dp', 'p-1'));

        self::assertSame([], $preparation->elements);
        self::assertSame([], $this->ia->preparationsRecues);
        self::assertSame([], $this->ia->appels);
    }

    public function testFonctionCoupeeRefuseSansAppeler(): void
    {
        $this->donnees();
        $this->ia->active = false;

        try {
            ($this->handler)(new PreparerPointCpDp('dominique-dp', 'p-1'));
            self::fail('La fonction coupée devait refuser.');
        } catch (IaDesactivee) {
            self::assertSame([], $this->ia->preparationsRecues);
            self::assertSame([], $this->ia->appels);
        }
    }

    public function testLePlafondPartageAvecLaSyntheseRefuseSansEnvoyerLAppel(): void
    {
        $this->donnees();
        $this->ia->remplir('dominique-dp', new \DateTimeImmutable('2026-12-16T08:00:00+01:00'), 20);

        try {
            ($this->handler)(new PreparerPointCpDp('dominique-dp', 'p-1'));
            self::fail('Le plafond devait refuser.');
        } catch (PlafondIaAtteint) {
            self::assertSame([], $this->ia->preparationsRecues);
        }
    }

    public function testUneErreurDuFournisseurOuUneReponseIllisibleEstJournaliseeEnEchec(): void
    {
        $this->donnees();
        $this->ia->enPanne = true;
        $this->essayer();
        $this->ia->enPanne = false;
        $this->ia->reponsePreparation = 'pas du JSON';
        $this->essayer();

        self::assertSame(['echec', 'echec'], array_column($this->ia->appels, 'resultat'));
    }

    public function testUnProjetInconnuEstRefuseSansAppel(): void
    {
        $this->expectException(ProjetInconnu::class);

        ($this->handler)(new PreparerPointCpDp('dominique-dp', 'p-inconnu'));
    }

    private function essayer(): void
    {
        try {
            ($this->handler)(new PreparerPointCpDp('dominique-dp', 'p-1'));
            self::fail('Le fournisseur indisponible devait remonter.');
        } catch (FournisseurIndisponible) {
        }
    }

    private function donnees(): void
    {
        $this->notes->ajouter(new Note('n-1', 'p-1', TypeNote::Decision, 'Choisir le fournisseur', 'camille-cp', new \DateTimeImmutable('2026-12-10')));
        $this->risques->ajouter(new Risque('r-1', 'p-1', 'Retard', GraviteRisque::Elevee, 'Renforcer', 'camille-cp', new \DateTimeImmutable('2027-02-01'), StatutRisque::Ouvert, 'camille-cp', new \DateTimeImmutable('2026-12-01')));
    }
}
