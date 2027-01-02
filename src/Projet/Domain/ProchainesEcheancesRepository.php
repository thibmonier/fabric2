<?php

declare(strict_types=1);

// Story: US-055

namespace App\Projet\Domain;

/** Port de lecture : les jalons et les échéances de facturation non facturées de projets déjà autorisés par l'appelant. */
interface ProchainesEcheancesRepository
{
    /**
     * En une seule requête : `$depuis` inclus, `$avant` exclu, la plus proche d'abord, `$limite` au plus.
     *
     * @param list<string> $projetIds
     *
     * @return list<EcheanceAVenir>
     */
    public function jalonsEtFacturations(array $projetIds, \DateTimeImmutable $depuis, \DateTimeImmutable $avant, int $limite): array;
}
