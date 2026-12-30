<?php

declare(strict_types=1);

// Story: US-025

namespace App\Projet\Domain\Ia;

/** Port : personnes connues, à pseudonymiser. */
interface PersonnesConnues
{
    /** @return array<string, string> nom affiché => code */
    public function noms(): array;
}
