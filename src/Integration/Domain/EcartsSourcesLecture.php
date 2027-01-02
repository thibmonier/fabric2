<?php

declare(strict_types=1);

// Story: US-069

namespace App\Integration\Domain;

/** Port de lecture des écarts : une lecture par famille, jamais une requête par projet ou par personne. `du` et `au` sont les lundis extrêmes de la fenêtre. */
interface EcartsSourcesLecture
{
    /** @return int la tolérance en centièmes de jour (table `seuil`, règle `ecart_sources`) */
    public function tolerance(): int;

    /** @return list<CelluleSources> les semaines où le planifié ferme dépasse le temps saisi de plus que la tolérance */
    public function planifiesSansTemps(\DateTimeImmutable $du, \DateTimeImmutable $au, int $tolerance): array;

    /** @return list<CelluleSources> les semaines où le temps saisi dépasse le planifié ferme de plus que la tolérance */
    public function tempsSansAffectation(\DateTimeImmutable $du, \DateTimeImmutable $au, int $tolerance): array;
}
