<?php

declare(strict_types=1);

// Story: US-016

namespace App\Integration\Domain;

/** Port de lecture de la file d'échec des traitements asynchrones. */
interface EchecsTraitement
{
    /** @return list<EchecTraitement> */
    public function tous(): array;
}
