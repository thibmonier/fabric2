<?php

declare(strict_types=1);

// Story: US-002

namespace App\Shared\Domain;

/** `Horloge::aujourdhui()` écrit une seule fois pour toutes les horloges : le jour civil de Paris à minuit, issu de `maintenant()`. */
trait JourCivilDeParis
{
    abstract public function maintenant(): \DateTimeImmutable;

    public function aujourdhui(): \DateTimeImmutable
    {
        return new \DateTimeImmutable($this->maintenant()->setTimezone(new \DateTimeZone('Europe/Paris'))->format('Y-m-d'));
    }
}
