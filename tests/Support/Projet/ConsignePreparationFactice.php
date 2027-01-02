<?php

declare(strict_types=1);

namespace App\Tests\Support\Projet;

use App\Projet\Domain\GraviteRisque;
use App\Projet\Domain\Ia\ConsignePreparationPoint;
use App\Projet\Domain\Ia\Pseudonymiseur;
use App\Projet\Domain\Note;
use App\Projet\Domain\Risque;
use App\Projet\Domain\StatutRisque;
use App\Projet\Domain\TypeNote;

/** Une consigne de préparation du point : une décision, une action et un risque, aux identifiants fixes. */
final class ConsignePreparationFactice
{
    public static function creer(): ConsignePreparationPoint
    {
        $notes = [
            new Note('n-1', 'p-1', TypeNote::Decision, 'Choisir le fournisseur', 'camille', new \DateTimeImmutable('2026-12-10')),
            new Note('n-2', 'p-1', TypeNote::Action, 'Relancer le client', 'camille', new \DateTimeImmutable('2026-12-09'), 'camille', new \DateTimeImmutable('2026-12-12')),
        ];
        $risque = new Risque('r-1', 'p-1', 'Retard de livraison', GraviteRisque::Elevee, 'Renforcer l\'équipe', 'camille', new \DateTimeImmutable('2027-02-01'), StatutRisque::Ouvert, 'camille', new \DateTimeImmutable('2026-12-01'));

        return ConsignePreparationPoint::depuis($notes, [$risque], new \DateTimeImmutable('2026-12-16'), new Pseudonymiseur([]));
    }
}
