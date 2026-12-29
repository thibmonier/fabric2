<?php

declare(strict_types=1);

// Story: US-014

namespace App\Projet\Domain;

/**
 * Entrée du fil d'un projet : note, décision ou action. Non modifiable après publication (réponse par défaut du sprint 4) :
 * aucune méthode ne la change. Le responsable et l'échéance n'existent que pour une action.
 */
final readonly class Note
{
    public function __construct(
        public string $id,
        public string $projetId,
        public TypeNote $type,
        public string $contenu,
        public string $auteur,
        public \DateTimeImmutable $creeLe,
        public ?string $responsable = null,
        public ?\DateTimeImmutable $echeance = null,
    ) {}
}
