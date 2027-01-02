<?php

declare(strict_types=1);

// Story: US-063

namespace App\Projet\Presentation\Web;

use App\Projet\Domain\Centiemes;
use App\Projet\Domain\ConfrontationParProfil;
use App\Projet\Domain\LigneConfrontation;
use App\Shared\Domain\LibelleProfil;

/**
 * La confrontation par profil (ADR-014) telle que l'écran la lit : lignes, ligne « Non ventilé », total du projet et données du graphique, sans décision dans le gabarit.
 * Même `ConfrontationParProfil` que l'API, donc mêmes jours par profil et même total (US-063 CA-6).
 */
final readonly class ConfrontationAffichee
{
    /** @param list<LigneAffichee> $lignes */
    private function __construct(public array $lignes, public ?string $nonVentile, public ?string $ventile, public ?LigneAffichee $total, private ?ConfrontationParProfil $source = null) {}

    public static function depuis(ConfrontationParProfil $confrontation): self
    {
        return new self(
            array_map(static fn(LigneConfrontation $l): LigneAffichee => self::vue($l, false), $confrontation->lignes),
            $confrontation->nonVentile > 0 ? JoursExtension::afficher(Centiemes::texte($confrontation->nonVentile)) : null,
            null === $confrontation->total?->reste ? null : JoursExtension::afficher(Centiemes::texte($confrontation->total->reste - $confrontation->nonVentile)),
            null === $confrontation->total ? null : self::vue($confrontation->total, true),
            $confrontation,
        );
    }

    /** @throws \OutOfBoundsException si aucun profil de ce code n'est affiché */
    public function ligne(string $code): LigneAffichee
    {
        foreach ($this->lignes as $ligne) {
            if ($ligne->code === $code) {
                return $ligne;
            }
        }

        throw new \OutOfBoundsException(\sprintf('Aucune ligne pour le profil « %s ».', $code));
    }

    /** Rien à confronter : ni affectation ni reste à faire. */
    public function estVide(): bool
    {
        return [] === $this->lignes && null === $this->nonVentile && null === $this->total;
    }

    /**
     * Une barre par profil (le « Non ventilé » reste hors graphique) : ferme, provisoire, jours non couverts et repère du reste à faire, en jours.
     *
     * @return array{categories: list<string>, ferme: list<float|int>, provisoire: list<float|int>, manque: list<float|int>, reperes: list<float|int|null>, annotations: list<string>, annotationsCourtes: list<string>, restes: list<string>}
     */
    public function graphique(): array
    {
        $donnees = ['categories' => [], 'ferme' => [], 'provisoire' => [], 'manque' => [], 'reperes' => [], 'annotations' => [], 'annotationsCourtes' => [], 'restes' => []];
        foreach ($this->source->lignes ?? [] as $rang => $ligne) {
            $vue = $this->lignes[$rang];
            $donnees['categories'][] = $vue->libelle;
            $donnees['ferme'][] = $ligne->ferme / 100;
            $donnees['provisoire'][] = $ligne->provisoire / 100;
            $donnees['manque'][] = null === $ligne->ecart ? 0 : max(0, $ligne->ecart->ecartAvecProvisoire()) / 100;
            $donnees['reperes'][] = null === $ligne->reste ? null : $ligne->reste / 100;
            $donnees['annotations'][] = self::annotation($vue);
            $donnees['annotationsCourtes'][] = self::annotationCourte($vue);
            $donnees['restes'][] = null === $vue->reste ? 'non saisi' : $vue->reste . ' j';
        }

        return $donnees;
    }

    private static function annotation(LigneAffichee $ligne): string
    {
        return match (true) {
            LigneAffichee::NON_SAISI === $ligne->statut => 'reste à faire non saisi',
            '0' === $ligne->ecart => 'couvert juste',
            LigneAffichee::NON_COUVERT === $ligne->statut => $ligne->ecart . ' j · non couvert',
            default => $ligne->ecart . ' j · couvert',
        };
    }

    /** Version brève pour les écrans étroits : l'état se lit encore sans la couleur (signe de l'écart, « non saisi »). */
    private static function annotationCourte(LigneAffichee $ligne): string
    {
        return match (true) {
            LigneAffichee::NON_SAISI === $ligne->statut => 'non saisi',
            '0' === $ligne->ecart => 'juste',
            default => $ligne->ecart . ' j',
        };
    }

    private static function vue(LigneConfrontation $ligne, bool $total): LigneAffichee
    {
        $jours = static fn(int $centiemes): string => JoursExtension::afficher(Centiemes::texte($centiemes));
        $ecart = $ligne->ecart;
        $signe = null === $ecart ? null : self::signe($ecart->ecartAvecProvisoire());
        [$statut, $texte, $detail] = self::statut($ligne, $total);

        return new LigneAffichee(
            $total ? null : $ligne->profil,
            $total ? 'Projet' : (null === $ligne->profil ? 'Sans profil' : LibelleProfil::de($ligne->profil)),
            null === $ligne->reste ? null : $jours($ligne->reste),
            $jours($ligne->ferme),
            $jours($ligne->provisoire),
            $jours($ligne->ferme + $ligne->provisoire),
            $signe,
            null === $ecart ? null : JoursExtension::afficher($ecart->ecartAvecProvisoireTexte()),
            $statut,
            $texte,
            $detail,
            $ligne->fin?->semaine?->format('Y-m-d'),
        );
    }

    /** Prévu moins reste à faire : « −12 » quand il manque 12 jours, « +4 » quand il y a 4 jours de marge. */
    private static function signe(int $resteMoinsPrevu): string
    {
        return match (true) {
            $resteMoinsPrevu > 0 => '−' . JoursExtension::afficher(Centiemes::texte($resteMoinsPrevu)),
            $resteMoinsPrevu < 0 => '+' . JoursExtension::afficher(Centiemes::texte(-$resteMoinsPrevu)),
            default => '0',
        };
    }

    /** @return array{string, string, string} statut, libellé du statut, précision */
    private static function statut(LigneConfrontation $ligne, bool $total): array
    {
        if (null === $ligne->fin) {
            return [LigneAffichee::NON_SAISI, 'Reste à faire non saisi', 'saisir le reste à faire'];
        }
        if (!$ligne->fin->estCouverte()) {
            return [LigneAffichee::NON_COUVERT, 'Non couvert', $total ? 'aucune extrapolation' : 'manque ' . JoursExtension::afficher((string) $ligne->fin->manqueTexte()) . ' j sur l\'horizon'];
        }
        $semaine = $ligne->fin->semaine;

        return null === $semaine
            ? [LigneAffichee::COUVERT, 'Couvert', 'aucune semaine à comparer']
            : [LigneAffichee::COUVERT, 'S' . (int) $semaine->format('W') . ' · ' . $semaine->format('d/m'), 'cumul atteint'];
    }
}
