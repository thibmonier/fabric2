<?php

declare(strict_types=1);

// Story: US-043

namespace App\Shared\Domain;

/** Résultat d'une sonde : l'état, le code HTTP éventuel et la durée. Jamais de jeton, de clé ni de corps de réponse. */
final readonly class ResultatSonde
{
    public function __construct(public EtatSonde $etat, public ?int $codeHttp, public int $dureeMs) {}

    public function libelle(): string
    {
        return null === $this->codeHttp ? $this->etat->value : \sprintf('%s (%d)', $this->etat->value, $this->codeHttp);
    }

    public function estSain(): bool
    {
        return !\in_array($this->etat, [EtatSonde::Refuse, EtatSonde::RefuseFacturation, EtatSonde::Injoignable], true);
    }
}
