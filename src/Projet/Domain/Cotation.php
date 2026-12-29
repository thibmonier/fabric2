<?php

declare(strict_types=1);

// Story: US-012

namespace App\Projet\Domain;

final readonly class Cotation
{
    public function __construct(public Axe $axe, public Statut $niveau, public Tendance $tendance) {}

    /** @throws PointHebdoInvalide le champ fautif est « cotations » (axe inconnu) ou « cotations.<axe>.niveau|tendance » */
    public static function depuis(string $axe, string $niveau, string $tendance): self
    {
        $axeConnu = Axe::tryFrom($axe) ?? throw new PointHebdoInvalide('cotations', \sprintf('« %s » n\'est pas un axe (%s).', $axe, implode(', ', array_column(Axe::cases(), 'value'))));

        return new self(
            $axeConnu,
            Statut::depuis($niveau, 'cotations.' . $axe . '.niveau'),
            Tendance::tryFrom($tendance) ?? throw new PointHebdoInvalide('cotations.' . $axe . '.tendance', \sprintf('« %s » n\'est pas une tendance (hausse, stable ou baisse).', $tendance)),
        );
    }
}
