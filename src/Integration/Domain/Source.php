<?php

declare(strict_types=1);

// Story: US-002

namespace App\Integration\Domain;

/** Origine des données (csv_everwin, csv_float…). Sert de portée à `cle_source`. */
final readonly class Source
{
    /** Source alimentée par l'API Float (US-024) : aucun fichier n'y est déposé. */
    public const string FLOAT_API = 'float_api';

    /** Export CSV « people » de Float (US-067, ADR-015) : un même fichier alimente les affectations et les absences. */
    public const string FLOAT_PEOPLE = 'float-people';

    public function __construct(public string $id, public string $code, public string $libelle) {}

    public function estUneApi(): bool
    {
        return self::FLOAT_API === $this->code;
    }

    /** Un fichier de cette source se dépose une fois par type d'objet : son empreinte de lot en tient compte. */
    public function alimentePlusieursTypes(): bool
    {
        return self::FLOAT_PEOPLE === $this->code;
    }
}
