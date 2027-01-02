<?php

declare(strict_types=1);

// Story: US-067

namespace App\Integration\Presentation\Web;

use App\Integration\Application\ExportFloatDepose;
use App\Integration\Domain\ResumeExport;
use Symfony\Component\HttpFoundation\Session\SessionInterface;

/** Retient, dans la session de l'administrateur, le dernier dépôt : le résumé lu dans le fichier n'est écrit nulle part ailleurs. */
final readonly class MemoireDepotFloat
{
    private const string CLE = 'depot_float_csv';

    public function retenir(SessionInterface $session, ExportFloatDepose $depose): void
    {
        $r = $depose->resume;
        $session->set(self::CLE, [
            'affectations' => $depose->idAffectations,
            'absences' => $depose->idAbsences,
            'organisation' => $r->organisation,
            'exporteLe' => $r->exporteLe->format(\DATE_ATOM),
            'premiere' => $r->premiereSemaine,
            'derniere' => $r->derniereSemaine,
            'semaines' => $r->semaines,
            'personnes' => $r->personnes,
            'nbAffectations' => $r->affectations,
            'nbAbsences' => $r->absences,
        ]);
    }

    /** @return array{resume: ResumeExport, affectations: string, absences: string}|null */
    public function retrouver(SessionInterface $session): ?array
    {
        $m = $session->get(self::CLE);
        if (!\is_array($m) || !isset($m['affectations'], $m['absences'], $m['organisation'], $m['exporteLe'], $m['premiere'], $m['derniere'], $m['semaines'], $m['personnes'], $m['nbAffectations'], $m['nbAbsences'])) {
            return null;
        }
        $entier = static fn(mixed $v): int => \is_int($v) ? $v : 0;
        $texte = static fn(mixed $v): string => \is_string($v) ? $v : '';

        return [
            'resume' => new ResumeExport($texte($m['organisation']), new \DateTimeImmutable($texte($m['exporteLe'])), $texte($m['premiere']), $texte($m['derniere']), $entier($m['semaines']), $entier($m['personnes']), $entier($m['nbAffectations']), $entier($m['nbAbsences'])),
            'affectations' => $texte($m['affectations']),
            'absences' => $texte($m['absences']),
        ];
    }
}
