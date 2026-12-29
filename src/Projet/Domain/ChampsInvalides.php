<?php

declare(strict_types=1);

// Story: US-014, US-015

namespace App\Projet\Domain;

/** Saisie refusée : un message par champ fautif, pour que l'écran les affiche sur le champ et que l'API les rende tous ensemble (422). */
final class ChampsInvalides extends \DomainException
{
    /** @param array<string, string> $erreurs message par champ */
    public function __construct(public readonly array $erreurs)
    {
        parent::__construct(implode(' ', array_map(static fn(string $champ, string $message): string => \sprintf('Champ « %s » : %s', $champ, $message), array_keys($erreurs), $erreurs)));
    }
}
