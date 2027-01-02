<?php

declare(strict_types=1);

namespace App\Tests\Unit\Projet\Infrastructure\Ia;

use App\Projet\Domain\Ia\ConsignePreparationPoint;
use App\Projet\Domain\Ia\PreparationPoint;
use App\Projet\Domain\Ia\Pseudonymiseur;
use App\Projet\Domain\Note;
use App\Projet\Domain\TypeNote;
use App\Projet\Infrastructure\Ia\AssistantRedactionSimule;
use App\Tests\Support\Projet\ConsignePreparationFactice;
use PHPUnit\Framework\TestCase;

// US-070 CA-3 : l'adaptateur simulé prépare le point de façon déterministe, à partir des seules sources reçues.
final class AssistantPreparationSimuleTest extends TestCase
{
    public function testLaPreparationEstDeterministeEtCiteChaqueSourceRecue(): void
    {
        $assistant = new AssistantRedactionSimule();
        $consigne = ConsignePreparationFactice::creer();

        $reponse = $assistant->preparer($consigne);

        self::assertSame($reponse, $assistant->preparer($consigne));
        $preparation = PreparationPoint::depuisReponse($reponse, $consigne, $assistant->simulation());
        self::assertCount(3, $preparation->elements);
        self::assertSame(0, $preparation->ecartes);
        self::assertSame(['n-1', 'n-2', 'r-1'], array_map(static fn($e) => $e->source->id, $preparation->elements));
        self::assertTrue($preparation->simulation);
    }

    public function testAuPlusDixElementsMemeAvecPlusDeSources(): void
    {
        $assistant = new AssistantRedactionSimule();
        $notes = [];
        for ($i = 1; $i <= 14; ++$i) {
            $notes[] = new Note('n-' . $i, 'p-1', TypeNote::Note, 'texte', 'camille', new \DateTimeImmutable('2026-12-10'));
        }
        $consigne = ConsignePreparationPoint::depuis($notes, [], new \DateTimeImmutable('2026-12-16'), new Pseudonymiseur([]));

        $preparation = PreparationPoint::depuisReponse($assistant->preparer($consigne), $consigne, true);

        self::assertCount(PreparationPoint::ELEMENTS_MAX, $preparation->elements);
        self::assertSame(0, $preparation->ecartes);
    }

    public function testLaDerniereConsigneRecueEstGardeePourLesTests(): void
    {
        $assistant = new AssistantRedactionSimule();
        $consigne = ConsignePreparationFactice::creer();

        $assistant->preparer($consigne);

        self::assertSame($consigne, $assistant->derniereConsignePreparation);
    }
}
