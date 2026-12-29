<?php

declare(strict_types=1);

// Story: US-012

namespace App\Projet\Domain;

/**
 * Statut global d'un point : celui que le chef de projet a saisi, celui qui est affiché (le rouge est imposé quand le seuil
 * critique est franchi) et la justification d'un statut plus favorable que le pire axe.
 */
final readonly class StatutGlobal
{
    public const int JUSTIFICATION_MAX = 2000;

    private function __construct(public Statut $saisi, public Statut $affiche, public ?string $justification) {}

    /** Reconstitue un statut déjà évalué (lecture en base) : aucune règle n'est rejouée. */
    public static function releve(Statut $saisi, Statut $affiche, ?string $justification): self
    {
        return new self($saisi, $affiche, $justification);
    }

    /** @throws PointHebdoInvalide statut plus favorable que le pire axe (ou que le seuil critique) sans justification */
    public static function evaluer(Statut $saisi, ?string $justification, Cotations $cotations, bool $seuilCritique): self
    {
        $justification = trim($justification ?? '');
        mb_strlen($justification) <= self::JUSTIFICATION_MAX || throw new PointHebdoInvalide('justification', \sprintf('La justification ne dépasse pas %d caractères.', self::JUSTIFICATION_MAX));

        $plancher = $seuilCritique ? Statut::Rouge : $cotations->pire();
        if ('' === $justification && $saisi->gravite() < $plancher->gravite()) {
            throw new PointHebdoInvalide('justification', 'Un statut plus favorable que le pire axe demande une justification.');
        }

        return new self($saisi, $seuilCritique ? Statut::Rouge : $saisi, '' === $justification ? null : $justification);
    }
}
