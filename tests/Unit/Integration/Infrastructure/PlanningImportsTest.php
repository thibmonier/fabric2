<?php

declare(strict_types=1);

namespace App\Tests\Unit\Integration\Infrastructure;

use App\Integration\Application\LancerImportFloat;
use App\Integration\Application\PurgerFichiersImports;
use App\Integration\Infrastructure\Scheduler\PlanningImports;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Scheduler\Generator\MessageContext;
use Symfony\Component\Scheduler\RecurringMessage;

// ADR-013 : le planning du module porte l'import Float quotidien et la purge des fichiers bruts conservés pour le rejeu.
final class PlanningImportsTest extends TestCase
{
    public function testLePlanningLanceLImportFloatEtPurgeLesFichiersBruts(): void
    {
        $messages = (new PlanningImports())->getSchedule()->getRecurringMessages();

        self::assertCount(2, $messages);
        self::assertSame([LancerImportFloat::class, PurgerFichiersImports::class], array_map(static fn(RecurringMessage $m): string => $m->getMessages(new MessageContext('default', 'id', $m->getTrigger(), new \DateTimeImmutable()))->current()::class, $messages));
    }
}
