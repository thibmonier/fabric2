<?php

declare(strict_types=1);

// Story: US-046

namespace App\Statistiques\Presentation\Web;

use App\Statistiques\Application\ConsulterRessources\Ressources;
use App\Statistiques\Application\ConsulterRessources\SemaineRessources;
use App\Statistiques\Domain\Quantite;

/** Mise en forme de l'écran « Staffing et ressources » : graphique en personnes (5 jours par personne), titre et libellés. Aucun calcul métier ici. */
final readonly class RessourcesVue
{
    private const array MOIS = ['janvier', 'février', 'mars', 'avril', 'mai', 'juin', 'juillet', 'août', 'septembre', 'octobre', 'novembre', 'décembre'];

    public function __construct(public Ressources $ressources) {}

    /** Résumé annoncé sous la barre de filtres (US-058) : personnes retenues et horizon. */
    public function resume(): string
    {
        $nombre = $this->ressources->nombrePersonnes;

        return \sprintf('%d personne%s · horizon de %s', $nombre, $nombre > 1 ? 's' : '', $this->ressources->horizon->libelle());
    }

    /** Un filtre de client ou de type qui ne retient aucune personne. */
    public function aucunResultat(): bool
    {
        return null !== $this->ressources->filtre && $this->ressources->filtre->estActif() && 0 === $this->ressources->nombrePersonnes;
    }

    public function titreGraphique(): string
    {
        $derniere = $this->ressources->semaines[\count($this->ressources->semaines) - 1];
        $debut = \sprintf('Fin %s', self::MOIS[(int) $derniere->debut->format('n') - 1]);
        $ecart = $derniere->ecartEnPersonnes();

        return match (true) {
            $ecart > 0 => \sprintf('%s, il manquera de l’activité pour %d %s', $debut, $ecart, 1 === $ecart ? 'personne' : 'personnes'),
            $ecart < 0 => \sprintf('%s, l’activité dépassera la capacité de %d %s', $debut, -$ecart, -1 === $ecart ? 'personne' : 'personnes'),
            default => \sprintf('%s, l’activité couvrira la capacité', $debut),
        };
    }

    /** @return list<string> */
    public function categories(): array
    {
        return array_map(static fn(SemaineRessources $s): string => \sprintf('S%d · %s', $s->numero, $s->debut->format('d/m')), $this->ressources->semaines);
    }

    /** @return list<array<string, mixed>> */
    public function series(): array
    {
        return [
            ['nom' => 'Ferme', 'jeton' => '--chart-1', 'etiquette' => '--chart-surface', 'valeurs' => $this->enPersonnes(static fn(SemaineRessources $s): Quantite => $s->ferme)],
            ['nom' => 'Provisoire', 'jeton' => '--chart-3', 'hachure' => true, 'valeurs' => $this->enPersonnes(static fn(SemaineRessources $s): Quantite => $s->provisoire)],
        ];
    }

    /** @return list<int> le trait de capacité de chaque semaine, en personnes */
    public function capacite(): array
    {
        return $this->enPersonnes(static fn(SemaineRessources $s): Quantite => $s->capacite);
    }

    /**
     * @param \Closure(SemaineRessources): Quantite $jours
     *
     * @return list<int>
     */
    private function enPersonnes(\Closure $jours): array
    {
        return array_map(static fn(SemaineRessources $s): int => SemaineRessources::enPersonnes($jours($s)), $this->ressources->semaines);
    }

    /** @return list<string> l'écart entre charge et capacité, écrit en fin de barre (« −2 » : deux personnes de capacité inutilisée) */
    public function annotations(): array
    {
        return array_map(static function (SemaineRessources $s): string {
            $ecart = $s->ecartEnPersonnes();

            return match (true) {
                $ecart > 0 => '−' . $ecart,
                $ecart < 0 => '+' . -$ecart,
                default => '0',
            };
        }, $this->ressources->semaines);
    }

    /** @return list<array{entete: string, valeurs: list<string>}> */
    public function complements(): array
    {
        return [
            ['entete' => 'Capacité (personnes)', 'valeurs' => array_map(strval(...), $this->capacite())],
            ['entete' => 'Écart (personnes)', 'valeurs' => $this->annotations()],
        ];
    }

    /** Titre du bloc des profils : dit si les profils libres couvrent les besoins, selon l'écart de chaque profil. */
    public function titreProfils(): string
    {
        foreach ($this->ressources->parProfil as $ligne) {
            if ($ligne->ecart()->estNegatif()) {
                return 'Les profils libres ne couvrent pas tous les besoins';
            }
        }

        return 'Les profils libres couvrent les besoins';
    }

    /** « S4 à S7 » : les quatre premières semaines, base des tuiles et du tableau des profils. */
    public function fenetreResume(): string
    {
        $semaines = \array_slice($this->ressources->semaines, 0, 4);

        return \sprintf('S%d à S%d', $semaines[0]->numero, $semaines[\count($semaines) - 1]->numero);
    }

    /** « S4 à S9 » : les six semaines du tableau des personnes. */
    public function fenetrePersonnes(): string
    {
        $dernier = $this->ressources->semainesPersonnes[\count($this->ressources->semainesPersonnes) - 1];

        return \sprintf('S%d à S%d', (int) $this->ressources->semainesPersonnes[0]->format('W'), (int) $dernier->format('W'));
    }

    public function moisTace(): string
    {
        return ucfirst(self::MOIS[(int) $this->ressources->activite->semaines[0]->debut->format('n') - 1]);
    }
}
