<?php

declare(strict_types=1);

// Story: US-006

namespace App\Statistiques\Domain;

/** Pourquoi un fait est complet ou non : sans reste à faire saisi sur chaque lot, l'atterrissage ne se calcule pas. */
enum StatutCalcul: string
{
    case Complet = 'complet';
    case ResteAFaireIncomplet = 'raf_incomplet';
}
