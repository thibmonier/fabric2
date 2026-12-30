<?php

declare(strict_types=1);

// Story: US-011, US-012, US-025

namespace App\Projet\Presentation\Api;

use App\Projet\Application\EnregistrerPointHebdo\CotationSaisie;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;

/** Lecture du corps JSON d'un point hebdomadaire, partagée par l'enregistrement et la proposition de synthèse : mêmes champs, mêmes erreurs 422. */
final readonly class CorpsPointHebdo
{
    /** @return array<array-key, mixed> */
    public static function lire(mixed $requete): array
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

    /** @return list<CotationSaisie> */
    public static function cotations(mixed $brutes): array
    {
        if (!\is_array($brutes)) {
            throw new UnprocessableEntityHttpException('Champ « cotations » : obligatoire (une cotation par axe).');
        }
        $cotations = [];
        foreach ($brutes as $brute) {
            if (!\is_array($brute) || !\is_string($brute['axe'] ?? null) || !\is_string($brute['niveau'] ?? null) || !\is_string($brute['tendance'] ?? null)) {
                throw new UnprocessableEntityHttpException('Champ « cotations » : chaque cotation porte un axe, un niveau et une tendance (texte).');
            }
            $cotations[] = new CotationSaisie($brute['axe'], $brute['niveau'], $brute['tendance']);
        }

        return $cotations;
    }

    /** @param array<array-key, mixed> $donnees */
    public static function entierFacultatif(array $donnees, string $champ): ?int
    {
        $valeur = $donnees[$champ] ?? null;
        if (null !== $valeur && !\is_int($valeur)) {
            throw new UnprocessableEntityHttpException(\sprintf('Champ « %s » : nombre entier attendu.', $champ));
        }

        return $valeur;
    }

    /** @param array<array-key, mixed> $donnees */
    public static function texteObligatoire(array $donnees, string $champ): string
    {
        return self::texteFacultatif($donnees, $champ) ?? throw new UnprocessableEntityHttpException(\sprintf('Champ « %s » : obligatoire.', $champ));
    }

    /** @param array<array-key, mixed> $donnees */
    public static function texteFacultatif(array $donnees, string $champ): ?string
    {
        $valeur = $donnees[$champ] ?? null;
        if (null !== $valeur && !\is_string($valeur)) {
            throw new UnprocessableEntityHttpException(\sprintf('Champ « %s » : texte attendu.', $champ));
        }

        return $valeur;
    }
}
