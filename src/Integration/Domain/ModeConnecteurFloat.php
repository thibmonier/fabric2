<?php

declare(strict_types=1);

// Story: US-043

namespace App\Integration\Domain;

/** Port : l'import Float parle-t-il à Float (réel) ou au jeu fictif (simulé) ? */
interface ModeConnecteurFloat
{
    public function estReel(): bool;
}
