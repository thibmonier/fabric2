<?php

declare(strict_types=1);

namespace App\Tests\Unit\Shared\Infrastructure;

use App\Integration\Infrastructure\Scheduler\PlanningImports;
use App\Projet\Infrastructure\Scheduler\PlanningAlertes;
use App\Shared\Infrastructure\Scheduler\PlanningDefaut;
use PHPUnit\Framework\TestCase;

// ADR-013 : Symfony n'admet qu'un fournisseur par planning ; `default` regroupe ceux des modules, un seul worker `scheduler_default` les consomme.
final class PlanningDefautTest extends TestCase
{
    public function testLePlanningParDefautRegroupeLesMessagesDesModules(): void
    {
        $planning = new PlanningDefaut([new PlanningImports(), new PlanningAlertes()]);

        self::assertCount(3, $planning->getSchedule()->getRecurringMessages());
    }

    public function testSansModuleLePlanningEstVide(): void
    {
        self::assertCount(0, (new PlanningDefaut([]))->getSchedule()->getRecurringMessages());
    }
}
