<?php

declare(strict_types=1);

namespace App\Tests\Support\Projet;

use App\Projet\Domain\EcheanceAVenir;
use App\Projet\Domain\ProchainesEcheancesRepository;

/** Jalons et échéances de facturation à venir, en mémoire : filtrés par projet et par fenêtre comme la requête SQL. */
final class EcheancesAVenirEnMemoire implements ProchainesEcheancesRepository
{
    /** @var list<EcheanceAVenir> */
    public array $echeances = [];
    public int $appels = 0;

    public function avec(EcheanceAVenir ...$echeances): self
    {
        array_push($this->echeances, ...$echeances);

        return $this;
    }

    public function jalonsEtFacturations(array $projetIds, \DateTimeImmutable $depuis, \DateTimeImmutable $avant, int $limite): array
    {
        ++$this->appels;
        $dans = array_values(array_filter($this->echeances, static fn(EcheanceAVenir $e): bool => \in_array($e->projetId, $projetIds, true) && $e->date >= $depuis && $e->date < $avant));
        usort($dans, static fn(EcheanceAVenir $a, EcheanceAVenir $b): int => $a->date <=> $b->date);

        return \array_slice($dans, 0, $limite);
    }
}
