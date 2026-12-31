<?php

declare(strict_types=1);

// Story: US-020

namespace App\Statistiques\Presentation\Web;

use App\Statistiques\Application\ChiffresBu\ChiffreBu;
use App\Statistiques\Application\ChiffresBu\ContexteNote;
use App\Statistiques\Application\ChiffresBu\Indicateur;
use App\Statistiques\Application\ChiffresBu\Operande;
use App\Statistiques\Domain\NiveauCible;
use App\Statistiques\Domain\Quantite;

/** Mise en forme française d'un chiffre de la BU pour son écran de détail : valeurs, cible, niveau, tendance. Aucun calcul ici. */
final readonly class ChiffreBuVue
{
    private const array SOURCES = ['temps' => 'temps', 'affectations' => 'affectations', 'absences' => 'congés', 'echeances' => 'échéances'];

    /** @param bool $aDate vrai pour le mois en cours, évalué « à date » */
    public TendanceChiffreVue $tendance;

    public function __construct(public ChiffreBu $chiffre, public Indicateur $indicateur, public bool $aDate = false)
    {
        $this->tendance = new TendanceChiffreVue($chiffre);
    }

    public function description(): string
    {
        return $this->indicateur->description();
    }

    public function sourceLibelle(): string
    {
        return self::SOURCES[$this->indicateur->source()] ?? $this->indicateur->source();
    }

    /** « Non disponible » ou « Masqué » à la place d'un chiffre inventé. */
    public function valeur(): string
    {
        return null === $this->chiffre->valeur ? (null === $this->chiffre->masque ? 'Non disponible' : 'Masqué') : $this->forme($this->chiffre->valeur);
    }

    public function forme(Quantite $valeur): string
    {
        [$nombre, $unite] = $this->parties($valeur);

        return $nombre . ' ' . $unite;
    }

    /** Le nombre seul d'une tuile (« 80,1 », « 258 », « 86 400 ») ; un tiret quand il n'y en a pas, jamais un chiffre inventé. */
    public function nombre(): string
    {
        return null === $this->chiffre->valeur ? '—' : $this->parties($this->chiffre->valeur)[0];
    }

    public function uniteAffichee(): string
    {
        return null === $this->chiffre->valeur ? '' : $this->parties($this->chiffre->valeur)[1];
    }

    public function indisponible(): bool
    {
        return null === $this->chiffre->valeur;
    }

    /** Libellé du badge d'une tuile : le niveau face à la cible, sinon « Masqué » ou « Non disponible ». */
    public function badge(): string
    {
        return $this->indisponible() ? (null === $this->chiffre->masque ? 'Non disponible' : 'Masqué') : $this->niveau();
    }

    /** Ligne d'explication sous le badge : cible et écart, mois précédent, périmètre du calcul. */
    public function note(): string
    {
        if (null !== $this->chiffre->masque) {
            return $this->chiffre->masque;
        }
        if ($this->indisponible() && null === $this->chiffre->sousLigne) {
            return 'Aucune donnée importée pour ' . $this->tendance->moisCourant() . '.';
        }

        return $this->indicateur->note(new ContexteNote($this->aDate, $this->precedent(), ($this->cible() ?? '') . $this->ecart(), $this->chiffre->sousLigne?->texte));
    }

    /** Système d'où vient la donnée : les congés viennent de Float, le reste d'Everwin. */
    public function systeme(): string
    {
        return 'absences' === $this->indicateur->source() ? 'float' : 'everwin';
    }

    public function cible(): ?string
    {
        $min = $this->chiffre->cibleMin;
        $max = $this->chiffre->cibleMax;
        if (null === $min) {
            return null;
        }

        return 'pct' === $this->chiffre->unite
            ? number_format((float) $min->enTexte(), 0, ',', ' ') . ' %'
            : (null === $max ? $this->forme($min) : number_format((float) $min->enTexte() / 1000, 0, ',', ' ') . ' à ' . $this->forme($max));
    }

    /** « Sous la cible de 85 % », « Dans la cible de 240 à 320 k€ » ou « Sans cible » : le niveau se dit toujours en toutes lettres. */
    public function niveau(): string
    {
        $niveau = $this->chiffre->niveau;
        $cible = $this->cible();

        return null === $niveau || null === $cible ? 'Sans cible' : $niveau->libelle() . ' de ' . $cible;
    }

    /** État du composant Badge : jamais la couleur seule, le libellé accompagne toujours. */
    public function etat(): string
    {
        return match ($this->chiffre->niveau) {
            NiveauCible::SousLaCible => 'a_surveiller',
            NiveauCible::DansLaCible, NiveauCible::AuDessus => 'sous_controle',
            null => 'neutre',
        };
    }

    public function operande(Operande $operande): string
    {
        if (null === $operande->valeur) {
            return 'non disponible';
        }
        $nombre = rtrim(rtrim(number_format((float) $operande->valeur->enTexte(), 2, ',', ' '), '0'), ',');

        return match ($operande->unite) {
            'j' => $nombre . ' j',
            'eur' => $nombre . ' €',
            default => $nombre,
        };
    }

    public function unite(): string
    {
        return 'pct' === $this->chiffre->unite ? '%' : '€';
    }

    /** @return array{string, string} nombre et unité : « 80,1 » « % », « 258 » « k€ », « 86 400 » « € » */
    private function parties(Quantite $valeur): array
    {
        $x = (float) $valeur->enTexte();

        return match (true) {
            'pct' === $this->chiffre->unite => [number_format($x, 1, ',', ' '), '%'],
            $this->indicateur->enKiloEuros() => [number_format($x / 1000, 0, ',', ' '), 'k€'],
            default => [number_format($x, 0, ',', ' '), '€'],
        };
    }

    private function ecart(): string
    {
        $min = $this->chiffre->cibleMin;
        $valeur = $this->chiffre->valeur;
        if (NiveauCible::SousLaCible !== $this->chiffre->niveau || null === $min || null === $valeur) {
            return '';
        }

        return ' · écart de ' . number_format((float) $min->enTexte() - (float) $valeur->enTexte(), 1, ',', ' ') . ' points';
    }

    /** « · décembre : 82,3 % » : le mois d'avant, quand il a une valeur. */
    private function precedent(): string
    {
        $avant = $this->tendance->precedent();

        return null === $avant ? '' : ' · ' . $avant[0] . ' : ' . $this->forme($avant[1]);
    }
}
