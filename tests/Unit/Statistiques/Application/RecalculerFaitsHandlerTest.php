<?php

declare(strict_types=1);

namespace App\Tests\Unit\Statistiques\Application;

use App\Statistiques\Application\RecalculerFaits;
use App\Statistiques\Application\RecalculerFaitsHandler;
use App\Statistiques\Domain\ProjetIntrouvable;
use App\Statistiques\Domain\Quantite;
use App\Statistiques\Domain\SommesFaits;
use App\Statistiques\Domain\StatutCalcul;
use App\Tests\Support\Statistiques\FaitsEnMemoire;
use App\Tests\Support\Statistiques\SourceFaitsEnMemoire;
use PHPUnit\Framework\TestCase;

final class RecalculerFaitsHandlerTest extends TestCase
{
    private const string PROJET = '0194f1c2-0001-7000-8000-000000000001';

    private FaitsEnMemoire $faits;
    private SourceFaitsEnMemoire $source;
    private \DateTimeImmutable $jour;

    protected function setUp(): void
    {
        $this->faits = new FaitsEnMemoire();
        $this->source = new SourceFaitsEnMemoire();
        $this->jour = new \DateTimeImmutable('2026-12-28');
    }

    public function testLeFaitDuJourReprendLeConsommeEtLeResteAFaire(): void
    {
        $this->source->avec(self::PROJET, new SommesFaits(Quantite::depuis('98'), Quantite::depuis('44.5')));

        $fait = $this->handler()(new RecalculerFaits(self::PROJET, $this->jour));

        self::assertSame('98.00', $fait->consomme()->enTexte());
        self::assertSame('44.50', $fait->resteAFaire()?->enTexte());
        self::assertSame(StatutCalcul::Complet, $fait->statut());
        self::assertSame($fait, $this->faits->trouver(self::PROJET, $this->jour));
    }

    public function testSansResteAFaireSaisiLeFaitEstIncomplet(): void
    {
        $this->source->avec(self::PROJET, new SommesFaits(Quantite::depuis('98'), null));

        $fait = $this->handler()(new RecalculerFaits(self::PROJET, $this->jour));

        self::assertNull($fait->resteAFaire());
        self::assertSame(StatutCalcul::ResteAFaireIncomplet, $fait->statut());
    }

    public function testRecalculerUnJourDejaCalculeRemplaceLeFaitSansLeDupliquer(): void
    {
        $this->source->avec(self::PROJET, new SommesFaits(Quantite::depuis('98'), null));
        $this->handler()(new RecalculerFaits(self::PROJET, $this->jour));
        $this->source->avec(self::PROJET, new SommesFaits(Quantite::depuis('100'), Quantite::depuis('10')));

        $fait = $this->handler()(new RecalculerFaits(self::PROJET, $this->jour));

        self::assertCount(1, $this->faits->faits);
        self::assertSame('100.00', $fait->consomme()->enTexte());
        self::assertSame('10.00', $fait->resteAFaire()?->enTexte());
        self::assertSame(StatutCalcul::Complet, $fait->statut());
    }

    public function testUnProjetInconnuNeProduitAucunFait(): void
    {
        $this->expectException(ProjetIntrouvable::class);

        try {
            $this->handler()(new RecalculerFaits(self::PROJET, $this->jour));
        } finally {
            self::assertSame([], $this->faits->faits);
        }
    }

    private function handler(): RecalculerFaitsHandler
    {
        return new RecalculerFaitsHandler($this->source, $this->faits);
    }
}
