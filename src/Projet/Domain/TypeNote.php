<?php

declare(strict_types=1);

// Story: US-014

namespace App\Projet\Domain;

enum TypeNote: string
{
    case Note = 'note';
    case Decision = 'decision';
    case Action = 'action';

    public function libelle(): string
    {
        return match ($this) {
            self::Note => 'Note',
            self::Decision => 'Décision',
            self::Action => 'Action',
        };
    }
}
