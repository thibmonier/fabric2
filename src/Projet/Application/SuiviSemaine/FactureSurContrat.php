<?php

declare(strict_types=1);

// Story: US-017

namespace App\Projet\Application\SuiviSemaine;

/** Part du contrat déjà facturée sur les projets d'un chef de projet : montants en euros (texte à 2 décimales) et pourcentage entier ; nuls sans échéance saisie. */
final readonly class FactureSurContrat
{
    public function __construct(public ?string $facture, public ?string $contrat, public ?int $pourcentage) {}
}
