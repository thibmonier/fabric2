<?php

declare(strict_types=1);

// Story: US-019

namespace App\Statistiques\Application\ActiviteQuatreSemaines;

use App\Shared\Domain\Horloge;
use App\Statistiques\Domain\ActiviteLecture;
use App\Statistiques\Domain\ActivitePersonneSemaine;
use App\Statistiques\Domain\CategorieActivite;
use App\Statistiques\Domain\NiveauIntercontrat;
use App\Statistiques\Domain\SeuilsIntercontrat;
use App\Statistiques\Domain\SeuilsIntercontratRepository;
use App\Statistiques\Domain\TauxIntercontrat;

/**
 * Activité des personnes facturables sur les N semaines (4 par défaut) qui suivent la semaine courante, du lundi suivant (fuseau Europe/Paris).
 * Le droit de voir l'activité de l'entité (directeur) est exigé par l'appelant. Rien n'est enregistré : taux et niveaux se calculent à chaque appel.
 */
final readonly class ConsulterActiviteHandler
{
    public const int SEMAINES = 4;
    private const int SEMAINES_MAX = 12;

    public function __construct(private ActiviteLecture $lecture, private SeuilsIntercontratRepository $seuils, private Horloge $horloge) {}

    /** @throws \InvalidArgumentException hors de 1 à 12 semaines */
    public function __invoke(int $semaines = self::SEMAINES, ?string $profil = null): ActiviteQuatreSemaines
    {
        if ($semaines < 1 || $semaines > self::SEMAINES_MAX) {
            throw new \InvalidArgumentException(\sprintf('Le nombre de semaines doit être compris entre 1 et %d.', self::SEMAINES_MAX));
        }
        $lundis = $this->lundis($semaines);
        $seuils = $this->seuils->seuils();
        $lignes = $this->lecture->personnes($lundis[0], $lundis[$semaines - 1], $profil);
        $parSemaine = [];
        foreach ($lignes as $ligne) {
            $parSemaine[$ligne->semaine->format('Y-m-d')][] = $ligne;
        }
        // Aucune affectation sur toute la fenêtre : le staffing n'est sans doute pas importé, donc pas de taux (jamais un 100 % inventé).
        $connu = array_any($lignes, static fn(ActivitePersonneSemaine $p): bool => !$p->ferme->estNul() || !$p->provisoire->estNul());

        return new ActiviteQuatreSemaines(
            array_map(fn(\DateTimeImmutable $lundi): SemaineActivite => self::semaine($lundi, $parSemaine[$lundi->format('Y-m-d')] ?? [], $seuils, $connu), $lundis),
            \count($parSemaine[$lundis[0]->format('Y-m-d')] ?? []),
            $seuils,
            $connu,
        );
    }

    /** @return non-empty-list<\DateTimeImmutable> */
    private function lundis(int $semaines): array
    {
        $aujourdhui = new \DateTimeImmutable($this->horloge->maintenant()->setTimezone(new \DateTimeZone('Europe/Paris'))->format('Y-m-d'));
        $suivant = $aujourdhui->modify('monday this week')->modify('+1 week');

        return array_map(static fn(int $rang): \DateTimeImmutable => $suivant->modify(\sprintf('+%d weeks', $rang)), range(0, $semaines - 1));
    }

    /** @param list<ActivitePersonneSemaine> $personnes */
    private static function semaine(\DateTimeImmutable $lundi, array $personnes, SeuilsIntercontrat $seuils, bool $staffingConnu): SemaineActivite
    {
        $effectifs = array_count_values(array_map(static fn(ActivitePersonneSemaine $p): string => $p->categorie()->value, $personnes));
        $sansMission = $effectifs[CategorieActivite::SansMission->value] ?? 0;
        $ferme = $effectifs[CategorieActivite::Ferme->value] ?? 0;
        $provisoire = $effectifs[CategorieActivite::Provisoire->value] ?? 0;
        $taux = $staffingConnu ? TauxIntercontrat::calculer($sansMission, $ferme + $provisoire + $sansMission) : null;

        return new SemaineActivite(
            $lundi,
            (int) $lundi->format('W'),
            $ferme,
            $provisoire,
            $effectifs[CategorieActivite::Conges->value] ?? 0,
            $sansMission,
            $taux,
            $taux?->niveau($seuils) ?? NiveauIntercontrat::Normal,
        );
    }
}
