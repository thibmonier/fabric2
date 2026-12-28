<?php

declare(strict_types=1);

// Story: US-001

namespace App\Acces\Presentation\Api;

use Symfony\Component\Validator\Constraints as Assert;

/** Corps de POST /api/v1/session. */
final class ProfilChoisi
{
    #[Assert\NotBlank]
    public string $profil = '';
}
