<?php

declare(strict_types=1);

namespace App\Tests\Unit\Statistiques\Application;

use App\Statistiques\Application\HistoriqueAtterrissageHandler;
use App\Statistiques\Domain\ContratProjet;
use App\Statistiques\Domain\ProjetIntrouvable;
use App\Statistiques\Domain\Quantite;
use App\Statistiques\Domain\SommesFaits;
use App\Tests\Support\Integration\HorlogeFixe;
use App\Tests\Support\Statistiques\ContratsEnMemoire;
use App\Tests\Support\Statistiques\SourceFaitsEnMemoire;
use PHPUnit\Framework\TestCase;

// US-022 : tendance du consommé et de l'atterrissage d'un projet, à la fin de chaque semaine (dimanche), jusqu'à aujourd'hui.
// L'horloge fixe est le lundi 28/12/2026 ; rien n'est inventé : sans reste à faire saisi à une date, pas d'atterrissage.
final class HistoriqueAtterrissageHandlerTest extends TestCase
{
    private const string PROJET = '0194f1c2-0001-7000-8000-000000000001';

    private SourceFaitsEnMemoire $source;
    private ContratsEnMemoire $contrats;

    protected function setUp(): void
    {
        $this->source = new SourceFaitsEnMemoire();
        $this->contrats = new ContratsEnMemoire();
        $this->contrats->avec(self::PROJET, new ContratProjet(Quantite::depuis('135'), null, Quantite::depuis('140')));
    }

    public function testUnPointParFinDeSemaineEtUnDernierPointAujourdhui(): void
    {
        $this->source->avecPremierJour(self::PROJET, '2026-12-09')
            ->avecJour(self::PROJET, '2026-12-13', $this->sommes('10', null))
            ->avecJour(self::PROJET, '2026-12-20', $this->sommes('20', '60'))
            ->avecJour(self::PROJET, '2026-12-27', $this->sommes('30', '50'))
            ->avecJour(self::PROJET, '2026-12-28', $this->sommes('32', '48'));

        $historique = $this->handler()(self::PROJET);

        self::assertSame(['2026-12-13', '2026-12-20', '2026-12-27', '2026-12-28'], array_map(static fn($p) => $p->jour->format('Y-m-d'), $historique->points));
        self::assertSame(['10.00', '20.00', '30.00', '32.00'], array_map(static fn($p) => $p->consomme->enTexte(), $historique->points));
    }

    public function testLAtterrissageEstLeConsommePlusLeResteAFaireEtAbsentSansResteAFaire(): void
    {
        $this->source->avecPremierJour(self::PROJET, '2026-12-09')
            ->avecJour(self::PROJET, '2026-12-13', $this->sommes('10', null))
            ->avecJour(self::PROJET, '2026-12-20', $this->sommes('20', '60'))
            ->avec(self::PROJET, $this->sommes('32', '48'));

        $historique = $this->handler()(self::PROJET);

        self::assertNull($historique->points[0]->atterrissage);
        self::assertSame('80.00', $historique->points[1]->atterrissage?->enTexte());
        self::assertSame('80.00', $historique->points[3]->atterrissage?->enTexte());
    }

    public function testLeBudgetEstLeBudgetReviseOuLeVenduSiRienNEstRevise(): void
    {
        $this->source->avecPremierJour(self::PROJET, '2026-12-27')->avec(self::PROJET, $this->sommes('1', null));

        self::assertSame('140.00', $this->handler()(self::PROJET)->budget?->enTexte());

        $this->contrats->avec(self::PROJET, new ContratProjet(Quantite::depuis('135'), null, null));
        self::assertSame('135.00', $this->handler()(self::PROJET)->budget?->enTexte());

        $this->contrats->avec(self::PROJET, new ContratProjet(Quantite::zero(), null, null));
        self::assertNull($this->handler()(self::PROJET)->budget);
    }

    public function testSansAucunTempsIlNYAPasDHistorique(): void
    {
        $this->source->avec(self::PROJET, $this->sommes('0', '10'));

        self::assertSame([], $this->handler()(self::PROJET)->points);
    }

    public function testUnPremierJourDansLeFuturNeDonneAucunPoint(): void
    {
        $this->source->avecPremierJour(self::PROJET, '2027-01-05')->avec(self::PROJET, $this->sommes('3', null));

        self::assertSame([], $this->handler()(self::PROJET)->points);
    }

    public function testLHistoriqueSeLimiteAux26DernieresSemaines(): void
    {
        $this->source->avecPremierJour(self::PROJET, '2025-01-06')->avec(self::PROJET, $this->sommes('3', null));

        $points = $this->handler()(self::PROJET)->points;

        self::assertCount(26, $points);
        self::assertSame('2026-12-28', $points[25]->jour->format('Y-m-d'));
        self::assertSame('2026-06-28', $points[0]->jour->format('Y-m-d'));
    }

    public function testUnProjetInconnuEstUneErreur(): void
    {
        $this->expectException(ProjetIntrouvable::class);

        $this->handler()('0194f1c2-0001-7000-8000-0000000000ff');
    }

    private function sommes(string $consomme, ?string $resteAFaire): SommesFaits
    {
        return new SommesFaits(Quantite::depuis($consomme), null === $resteAFaire ? null : Quantite::depuis($resteAFaire));
    }

    private function handler(): HistoriqueAtterrissageHandler
    {
        return new HistoriqueAtterrissageHandler($this->source, $this->contrats, new HorlogeFixe());
    }
}
