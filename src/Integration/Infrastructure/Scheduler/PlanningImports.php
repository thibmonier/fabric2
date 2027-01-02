<?php

declare(strict_types=1);

// Story: US-024

namespace App\Integration\Infrastructure\Scheduler;

use App\Integration\Application\LancerImportFloat;
use App\Integration\Application\PurgerFichiersImports;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;
use Symfony\Component\Scheduler\RecurringMessage;
use Symfony\Component\Scheduler\Schedule;
use Symfony\Component\Scheduler\ScheduleProviderInterface;

// `every` et non `cron` : l'expression cron exige dragonmantank/cron-expression, absent des dépendances (seule TASK-247 modifie composer.json).
/** Import Float chaque jour à 06:00, heure de Paris ; purge horaire des fichiers bruts conservés depuis plus de 7 jours. Regroupé dans le planning `default` par PlanningDefaut (ADR-013). Exige en exploitation : `messenger:consume scheduler_default async` (ADR-011). */
#[AutoconfigureTag('app.planning')]
final class PlanningImports implements ScheduleProviderInterface
{
    public function getSchedule(): Schedule
    {
        return (new Schedule())
            ->add(RecurringMessage::every('1 day', new LancerImportFloat(), from: new \DateTimeImmutable('2027-01-01 ' . LancerImportFloat::HEURE, new \DateTimeZone(LancerImportFloat::FUSEAU))))
            ->add(RecurringMessage::every('1 hour', new PurgerFichiersImports()));
    }
}
