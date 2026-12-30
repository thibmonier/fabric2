<?php

declare(strict_types=1);

namespace App\Tests\Unit\Projet\Infrastructure\Ia;

use App\Projet\Domain\Cotation;
use App\Projet\Domain\Cotations;
use App\Projet\Domain\Ia\ConsigneSynthese;
use App\Projet\Domain\Ia\Pseudonymiseur;
use App\Projet\Domain\Statut;
use App\Projet\Infrastructure\Ia\AssistantRedactionSimule;
use PHPUnit\Framework\TestCase;

// US-025 : l'adaptateur simulé (dev, test, demo) est déterministe et garde la dernière consigne reçue.
final class AssistantRedactionSimuleTest extends TestCase
{
    public function testLaPropositionEstDeterministeEtMentionneLesAxesCotes(): void
    {
        $assistant = new AssistantRedactionSimule();
        $consigne = self::consigne();

        $premiere = $assistant->proposer($consigne);

        self::assertSame($premiere, $assistant->proposer($consigne));
        self::assertStringContainsString('Statut global à surveiller', $premiere);
        self::assertSame(0, preg_match('/\d/', $premiere));
    }

    public function testLaDerniereConsigneRecueEstGardeePourLesTests(): void
    {
        $assistant = new AssistantRedactionSimule();
        $consigne = self::consigne();

        $assistant->proposer($consigne);

        self::assertSame($consigne, $assistant->derniereConsigne);
    }

    private static function consigne(): ConsigneSynthese
    {
        $cotations = Cotations::depuis([
            Cotation::depuis('delais', 'orange', 'baisse'),
            Cotation::depuis('perimetre_qualite', 'vert', 'stable'),
            Cotation::depuis('budget', 'vert', 'stable'),
            Cotation::depuis('relation_client', 'vert', 'hausse'),
        ]);

        return ConsigneSynthese::depuis($cotations, Statut::Orange, null, null, new Pseudonymiseur([]));
    }
}
