<?php

declare(strict_types=1);

namespace App\Tests\Unit\Projet\Infrastructure\Scheduler;

use App\Projet\Application\ControlerAlertes\ControlerAlertes;
use App\Projet\Infrastructure\Scheduler\PlanningAlertes;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Scheduler\Generator\MessageContext;

// US-056 CA-1 : le contrôle des alertes est planifié toutes les heures.
final class PlanningAlertesTest extends TestCase
{
    public function testLeControleEstPlanifieToutesLesHeures(): void
    {
        $messages = (new PlanningAlertes())->getSchedule()->getRecurringMessages();

        self::assertCount(1, $messages);
        $declencheur = $messages[0]->getTrigger();
        $premier = $declencheur->getNextRunDate(new \DateTimeImmutable('2027-01-05T10:20:00+01:00'));
        self::assertNotNull($premier);
        $suivant = $declencheur->getNextRunDate($premier);
        self::assertNotNull($suivant);
        self::assertSame(3600, $suivant->getTimestamp() - $premier->getTimestamp());
        $contexte = new MessageContext('default', 'id', $declencheur, new \DateTimeImmutable());
        self::assertInstanceOf(ControlerAlertes::class, iterator_to_array($messages[0]->getMessages($contexte), false)[0]);
    }
}
