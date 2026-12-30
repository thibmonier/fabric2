<?php

declare(strict_types=1);

// Story: US-017

namespace App\Projet\Presentation\Api;

use App\Projet\Application\SuiviSemaine\FactureSurContrat;
use App\Projet\Application\SuiviSemaine\TempsSaisisSemaine;

/** Les deux cartes de suivi de l'accueil du chef de projet : facturé sur contrat et temps saisis de la dernière semaine complète. Chaque valeur est nulle quand elle n'est pas calculable. */
final readonly class SuiviSemaineApi
{
    /**
     * @param array{facture: ?string, contrat: ?string, pourcentage: ?int}                                                      $facture
     * @param array{semaine: int, saisis: string, attendus: ?string, manquants: ?string, projetLePlusEnRetard: ?string}        $tempsSaisis
     */
    public function __construct(public array $facture, public array $tempsSaisis) {}

    public static function depuis(FactureSurContrat $f, TempsSaisisSemaine $t): self
    {
        return new self(
            ['facture' => $f->facture, 'contrat' => $f->contrat, 'pourcentage' => $f->pourcentage],
            ['semaine' => $t->semaine, 'saisis' => $t->saisis, 'attendus' => $t->attendus, 'manquants' => $t->manquants, 'projetLePlusEnRetard' => $t->projetLePlusEnRetard],
        );
    }
}
