<?php

declare(strict_types=1);

// Story: US-015

namespace App\Projet\Presentation\Api;

use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;

/** Lecture du corps JSON d'une requête d'écriture : 400 sans requête, 422 si ce n'est pas du JSON. */
final class Corps
{
    /** @return array<mixed> */
    public static function json(mixed $requete): array
    {
        if (!$requete instanceof Request) {
            throw new BadRequestHttpException('Requête JSON attendue.');
        }
        try {
            return $requete->toArray();
        } catch (\Throwable $erreur) {
            throw new UnprocessableEntityHttpException('Corps JSON invalide.', $erreur);
        }
    }
}
