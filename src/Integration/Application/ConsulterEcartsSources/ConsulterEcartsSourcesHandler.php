<?php

declare(strict_types=1);

// Story: US-069

namespace App\Integration\Application\ConsulterEcartsSources;

use App\Integration\Domain\CelluleSources;
use App\Integration\Domain\EcartEntreSources;
use App\Integration\Domain\EcartsSourcesLecture;
use App\Integration\Domain\Source;
use App\Shared\Application\FraicheurSources;
use App\Shared\Domain\Horloge;

/**
 * Écran et API « Écarts entre sources » : même requête, même handler ; le droit (directeur et administrateur) est exigé par l'appelant.
 * La règle d'écart est celle du domaine (`EcartEntreSources`, tolérance de la table `seuil`) ; les filtres sont validés contre une liste fermée (un identifiant de projet, un des huit lundis).
 */
final readonly class ConsulterEcartsSourcesHandler
{
    private const string EVERWIN = 'csv_everwin';

    public function __construct(private EcartsSourcesLecture $lecture, private FraicheurSources $fraicheur, private Horloge $horloge) {}

    /** @throws \InvalidArgumentException le filtre n'est pas un identifiant de projet ou l'un des huit lundis de la fenêtre */
    public function __invoke(ConsulterEcartsSources $demande): EcartsSources
    {
        $aujourdhui = $this->horloge->aujourdhui();
        [$du, $au] = EcartEntreSources::fenetre($aujourdhui);
        $semaines = $this->semaines($du, $au);
        $this->controler($demande, $semaines);
        $tolerance = $this->lecture->tolerance();
        $planifies = $this->lignes($this->lecture->planifiesSansTemps($du, $au, $tolerance), $tolerance, $aujourdhui);
        $temps = $this->lignes($this->lecture->tempsSansAffectation($du, $au, $tolerance), $tolerance, $aujourdhui);
        $dates = $this->dates();

        return new EcartsSources($tolerance, $du, $au, $this->filtrer($planifies, $demande), $this->filtrer($temps, $demande), $this->projets([...$planifies, ...$temps]), $semaines, $dates[Source::FLOAT_PEOPLE] ?? null, $dates[self::EVERWIN] ?? null);
    }

    /** @param list<\DateTimeImmutable> $semaines */
    private function controler(ConsulterEcartsSources $demande, array $semaines): void
    {
        if (null !== $demande->projet && !preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i', $demande->projet)) {
            throw new \InvalidArgumentException('Le projet demandé n\'est pas un identifiant de projet.');
        }
        if (null !== $demande->semaine && [] === array_filter($semaines, static fn(\DateTimeImmutable $s): bool => $s->format('Y-m-d') === $demande->semaine)) {
            throw new \InvalidArgumentException('La semaine demandée n\'est pas l\'un des lundis des 8 dernières semaines (aaaa-mm-jj).');
        }
    }

    /**
     * @param list<CelluleSources> $cellules
     *
     * @return list<LigneEcart> la semaine la plus récente d'abord, puis par personne et par projet
     */
    private function lignes(array $cellules, int $tolerance, \DateTimeImmutable $aujourdhui): array
    {
        $lignes = [];
        foreach ($cellules as $cellule) {
            $ecart = EcartEntreSources::evaluer($cellule->collaborateurId, $cellule->projetId, $cellule->semaine, $cellule->planifie, $cellule->saisi, $tolerance, $aujourdhui);
            null !== $ecart && $lignes[] = LigneEcart::depuis($cellule, $ecart);
        }
        usort($lignes, static fn(LigneEcart $a, LigneEcart $b): int => [$b->semaine, $a->personne, $a->projet] <=> [$a->semaine, $b->personne, $b->projet]);

        return $lignes;
    }

    /**
     * @param list<LigneEcart> $lignes
     *
     * @return list<LigneEcart>
     */
    private function filtrer(array $lignes, ConsulterEcartsSources $demande): array
    {
        return array_values(array_filter($lignes, static fn(LigneEcart $l): bool => (null === $demande->projet || $l->projetId === strtolower($demande->projet)) && (null === $demande->semaine || $l->semaine->format('Y-m-d') === $demande->semaine)));
    }

    /**
     * @param list<LigneEcart> $lignes
     *
     * @return array<string, string>
     */
    private function projets(array $lignes): array
    {
        $projets = [];
        foreach ($lignes as $ligne) {
            $projets[$ligne->projetId] = $ligne->projet;
        }
        asort($projets);

        return $projets;
    }

    /** @return list<\DateTimeImmutable> les huit lundis, du plus récent au plus ancien */
    private function semaines(\DateTimeImmutable $du, \DateTimeImmutable $au): array
    {
        $semaines = [];
        for ($lundi = $au; $lundi >= $du; $lundi = $lundi->modify('-1 week')) {
            $semaines[] = $lundi;
        }

        return $semaines;
    }

    /** @return array<string, \DateTimeImmutable> dernier import appliqué par code de source */
    private function dates(): array
    {
        $dates = [];
        foreach ($this->fraicheur->parSource() as $source) {
            null !== $source->derniereLe && $dates[$source->code] = $source->derniereLe;
        }

        return $dates;
    }
}
