<?php

declare(strict_types=1);

namespace App\Tests\Behat;

use App\Tests\Support\HorlogeFigee;
use Behat\Behat\Context\Context;
use Behat\Hook\AfterScenario;
use Behat\Step\Given;

/** Date du jour des scénarios : « Soit nous sommes le 16/12/2026 » fige l'horloge de l'application jusqu'à la fin du scénario. */
final class HorlogeContext implements Context
{
    #[Given('nous sommes le :jour')]
    public function nousSommesLe(string $jour): void
    {
        $date = \DateTimeImmutable::createFromFormat('!d/m/Y', $jour, new \DateTimeZone('Europe/Paris')) ?: throw new \LogicException('Date attendue au format jj/mm/aaaa : ' . $jour);
        HorlogeFigee::figer($date->setTime(10, 0)->format(\DATE_ATOM));
    }

    #[AfterScenario]
    public function retablirLHorloge(): void
    {
        HorlogeFigee::degeler();
    }
}
