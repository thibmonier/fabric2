<?php

declare(strict_types=1);

// Story: US-056

namespace App\Shared\Infrastructure\Scheduler;

use Symfony\Component\DependencyInjection\Attribute\AutowireIterator;
use Symfony\Component\Scheduler\Attribute\AsSchedule;
use Symfony\Component\Scheduler\Schedule;
use Symfony\Component\Scheduler\ScheduleProviderInterface;

/**
 * Symfony n'admet qu'un fournisseur par planning : le planning `default` (transport `scheduler_default`) regroupe ceux des modules, tagués `app.planning`
 * (import Float à 06:00, contrôle des alertes toutes les heures). Un seul worker suffit (ADR-011, ADR-013).
 */
#[AsSchedule('default')]
final readonly class PlanningDefaut implements ScheduleProviderInterface
{
    /** @param iterable<ScheduleProviderInterface> $plannings */
    public function __construct(#[AutowireIterator('app.planning')] private iterable $plannings) {}

    public function getSchedule(): Schedule
    {
        $planning = new Schedule();
        foreach ($this->plannings as $module) {
            $planning->add(...$module->getSchedule()->getRecurringMessages());
        }

        return $planning;
    }
}
