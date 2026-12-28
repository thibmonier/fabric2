<?php

declare(strict_types=1);

// Story: US-003

namespace App\Shared\Domain;

/** Ce qu'un droit sur un projet doit savoir de lui : son chef de projet (code du profil, sans clé étrangère). */
interface ProjetAvecResponsable
{
    public function chefProjetCode(): string;
}
