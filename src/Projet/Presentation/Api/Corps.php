<?php

declare(strict_types=1);

// Story: US-015

namespace App\Projet\Presentation\Api;

use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;
use Symfony\Component\HttpKernel\Exception\UnsupportedMediaTypeHttpException;

/** Lecture du corps JSON d'une requête d'écriture : 400 sans requête, 415 hors application/json, 422 si ce n'est pas du JSON. */
final class Corps
{
    /** @return array<mixed> */
    public static function json(mixed $requete): array
    {
        if (!$requete instanceof Request) {
            throw new BadRequestHttpException('Requête JSON attendue.');
        }
        // Un formulaire inter-sites ne peut pas poser ce type : refuser les autres ferme le CSRF sur un cookie SameSite=lax seul.
        if ('json' !== $requete->getContentTypeFormat()) {
            throw new UnsupportedMediaTypeHttpException('Content-Type application/json attendu.');
        }
        try {
            return $requete->toArray();
        } catch (\Throwable $erreur) {
            throw new UnprocessableEntityHttpException('Corps JSON invalide.', $erreur);
        }
    }
}
