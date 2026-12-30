<?php

declare(strict_types=1);

namespace App\Tests\Unit\Integration\Infrastructure\Scheduler;

use App\Integration\Application\LancerImportFloat;
use App\Integration\Infrastructure\Scheduler\PlanningImports;
use PHPUnit\Framework\TestCase;

// US-024 : import Float chaque jour à 06:00, heure de Paris (décision du PO).
final class PlanningImportsTest extends TestCase
{
    public function testLImportFloatEstPlanifieChaqueJourASixHeuresHeureDeParis(): void
    {
        $messages = (new PlanningImports())->getSchedule()->getRecurringMessages();

        self::assertCount(1, $messages);
        $paris = new \DateTimeZone('Europe/Paris');
        $prochain = $messages[0]->getTrigger()->getNextRunDate(new \DateTimeImmutable('2027-01-04 00:30', $paris));
        self::assertEquals(new \DateTimeImmutable('2027-01-04 06:00', $paris), $prochain);
        $suivant = $messages[0]->getTrigger()->getNextRunDate(new \DateTimeImmutable('2027-01-04 06:00', $paris));
        self::assertEquals(new \DateTimeImmutable('2027-01-05 06:00', $paris), $suivant);
        // Changement d'heure (28/03/2027) : l'heure locale reste 06:00.
        $heureEte = $messages[0]->getTrigger()->getNextRunDate(new \DateTimeImmutable('2027-03-27 07:00', $paris));
        self::assertEquals(new \DateTimeImmutable('2027-03-28 06:00', $paris), $heureEte);
        $contexte = new \Symfony\Component\Scheduler\Generator\MessageContext('default', 'id', $messages[0]->getTrigger(), new \DateTimeImmutable());
        self::assertInstanceOf(LancerImportFloat::class, iterator_to_array($messages[0]->getMessages($contexte), false)[0]);
    }
}
