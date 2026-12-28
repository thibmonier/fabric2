<?php

declare(strict_types=1);

// Story: US-004

namespace App\Integration\Application;

use App\Integration\Domain\Anomalie;

/** `type` est le libellé en toutes lettres ; `code` la valeur stable (`identifiant_inconnu`). `typeObjetReference` et `cleReference` disent quoi relier. */
final readonly class AnomalieVue
{
    public function __construct(
        public int $ligne,
        public string $type,
        public string $message,
        public string $code = '',
        public bool $resolue = false,
        public ?string $typeObjetReference = null,
        public ?string $cleReference = null,
    ) {}

    public static function depuis(Anomalie $anomalie): self
    {
        return new self(
            $anomalie->ligne,
            $anomalie->type->libelle(),
            $anomalie->message,
            $anomalie->type->value,
            $anomalie->resolue,
            $anomalie->typeReference?->value,
            $anomalie->cleReference,
        );
    }
}
