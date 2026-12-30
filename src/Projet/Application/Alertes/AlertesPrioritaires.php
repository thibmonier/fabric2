<?php

declare(strict_types=1);

// Story: US-017

namespace App\Projet\Application\Alertes;

/** @param list<AlerteExpliquee> $alertes les plus graves d'abord, puis les plus anciennes, dans la limite de l'accueil ; `total` compte toutes les alertes ouvertes du périmètre */
final readonly class AlertesPrioritaires
{
    public function __construct(public int $total, public array $alertes) {}
}
