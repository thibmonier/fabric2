<?php

declare(strict_types=1);

// Story: US-025

namespace App\Projet\Domain\Ia;

use App\Projet\Domain\Cotations;
use App\Projet\Domain\Statut;
use App\Projet\Domain\Tendance;

/** Ce qu'on envoie au fournisseur : une instruction fixe et des données minimisées (niveaux, tendances, texte pseudonymisé). */
final readonly class ConsigneSynthese
{
    public const string INSTRUCTION = 'Tu aides un chef de projet à rédiger la synthèse de son point hebdomadaire. À partir des niveaux et des tendances fournis, écris une synthèse factuelle en français, de trois à cinq phrases, sans inventer de chiffre ni de nom. Les personnes sont désignées par un code : conserve-le tel quel.';

    private function __construct(public string $donnees) {}

    public static function depuis(Cotations $cotations, Statut $statutGlobal, ?string $justification, ?string $notes, Pseudonymiseur $pseudonymiseur): self
    {
        $lignes = ['Statut global : ' . $statutGlobal->libelle()];
        foreach ($cotations->toutes() as $cotation) {
            $lignes[] = \sprintf('%s : %s, %s', $cotation->axe->libelle(), $cotation->niveau->libelle(), self::tendance($cotation->tendance));
        }
        foreach (['Justification' => $justification, 'Notes' => $notes] as $rubrique => $texte) {
            $propre = trim($texte ?? '');
            '' === $propre || $lignes[] = $rubrique . ' : ' . $pseudonymiseur->appliquer($propre);
        }

        return new self(implode("\n", $lignes));
    }

    public function taille(): int
    {
        return mb_strlen($this->donnees);
    }

    private static function tendance(Tendance $tendance): string
    {
        return match ($tendance) {
            Tendance::Hausse => 'en hausse',
            Tendance::Stable => 'stable',
            Tendance::Baisse => 'en baisse',
        };
    }
}
