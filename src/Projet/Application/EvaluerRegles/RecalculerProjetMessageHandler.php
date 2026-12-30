<?php

declare(strict_types=1);

// Story: US-016

namespace App\Projet\Application\EvaluerRegles;

/** Trois réessais puis file `failed` (messenger.yaml) : l'erreur remonte telle quelle, aucune alerte partielle n'a été écrite. */
final readonly class RecalculerProjetMessageHandler
{
    public function __construct(private EvaluerReglesProjetHandler $evaluer) {}

    public function __invoke(RecalculerProjetMessage $message): void
    {
        ($this->evaluer)($message->projetId);
    }
}
