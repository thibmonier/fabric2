<?php

declare(strict_types=1);

// Story: US-048

namespace App\Statistiques\Domain;

/** Une échéance non encore facturée du bloc « Factures à émettre » : le projet, la date prévue, le montant, et les jours de retard (0 tant que la date n'est pas passée). */
final readonly class EcheanceAEmettre
{
    public function __construct(public string $projet, public \DateTimeImmutable $date, public Quantite $montant, public int $joursRetard) {}
}
