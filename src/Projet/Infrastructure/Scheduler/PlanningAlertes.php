<?php

declare(strict_types=1);

// Story: US-056

namespace App\Projet\Infrastructure\Scheduler;

use App\Projet\Application\ControlerAlertes\ControlerAlertes;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;
use Symfony\Component\Scheduler\RecurringMessage;
use Symfony\Component\Scheduler\Schedule;
use Symfony\Component\Scheduler\ScheduleProviderInterface;

/** Contrôle des alertes toutes les heures (ADR-013). Regroupé dans le planning `default` par PlanningDefaut : même worker `scheduler_default` que l'import. */
#[AutoconfigureTag('app.planning')]
final class PlanningAlertes implements ScheduleProviderInterface
{
    public function getSchedule(): Schedule
    {
        return (new Schedule())->add(RecurringMessage::every('1 hour', new ControlerAlertes()));
    }
}
