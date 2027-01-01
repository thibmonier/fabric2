<?php

declare(strict_types=1);

// Story: US-054

namespace App\Projet\Domain;

/** Accusé de réception : qui (code du chef de projet) et quand. L'alerte reste visible et comptée. */
final readonly class AccuseAlerte
{
    public function __construct(public string $par, public \DateTimeImmutable $le) {}
}
