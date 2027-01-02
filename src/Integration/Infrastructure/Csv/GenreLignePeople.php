<?php

declare(strict_types=1);

// Story: US-067

namespace App\Integration\Infrastructure\Csv;

/** Nature d'une ligne de l'export « people » de Float. */
enum GenreLignePeople
{
    /** Project renseigné : heures passées sur un projet. */
    case Affectation;
    /** Time off renseigné (« Absence », « SIRH »…). */
    case Absence;
    /** Ligne SCHEDULED : total planifié par Float, sert de contrôle. */
    case Planifie;
    /** Ligne CAPACITY : reconnue, jamais importée. */
    case Capacite;
    /** Ligne vide : fin du bloc d'une personne. */
    case Vide;
    /** Ni projet ni absence (par exemple une tâche sans projet) : signalée si elle porte des heures. */
    case Autre;
}
