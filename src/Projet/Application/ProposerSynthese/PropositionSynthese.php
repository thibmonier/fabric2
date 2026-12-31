<?php

declare(strict_types=1);

// Story: US-025

namespace App\Projet\Application\ProposerSynthese;

/** Proposition à relire : rien n'est enregistré dans le point tant que le chef de projet ne le publie pas avec le texte retenu. */
final readonly class PropositionSynthese
{
    public const string ETAT = 'proposition_a_valider';

    public function __construct(public string $texte) {}
}
