<?php

declare(strict_types=1);

// Story: US-020

namespace App\Statistiques\Presentation\Web;

use App\Statistiques\Application\ChiffresBu\ChiffreBu;
use App\Statistiques\Application\ChiffresBu\Operande;
use App\Statistiques\Domain\NiveauCible;
use App\Statistiques\Domain\Quantite;

/** Mise en forme française d'un chiffre de la BU pour son écran de détail : valeurs, cible, niveau, tendance. Aucun calcul ici. */
final readonly class ChiffreBuVue
{
    private const array MOIS_LONGS = ['janvier', 'février', 'mars', 'avril', 'mai', 'juin', 'juillet', 'août', 'septembre', 'octobre', 'novembre', 'décembre'];
    private const array MOIS_COURTS = ['janv.', 'févr.', 'mars', 'avr.', 'mai', 'juin', 'juil.', 'août', 'sept.', 'oct.', 'nov.', 'déc.'];
    private const array DESCRIPTIONS = [
        'tace' => 'Taux d\'activité congés exclus',
        'intercontrat' => 'Part des jours disponibles sans affectation',
        'conges' => 'Part des jours ouvrés passés en congés',
        'ca_produit' => 'Chiffre d\'affaires produit sur le mois',
        'marge' => 'Marge sur le chiffre d\'affaires produit',
        'tjm_realise' => 'TJM moyen réalisé : CA produit par jour facturé',
        'carnet' => 'Montant restant à produire sur les contrats',
        'facturation' => 'Échéances facturées dans le mois',
    ];
    private const array SOURCES = ['temps' => 'temps', 'affectations' => 'affectations', 'absences' => 'congés', 'echeances' => 'échéances'];

    /** @param bool $aDate vrai pour le mois en cours, évalué « à date » */
    public function __construct(public ChiffreBu $chiffre, public string $source, public bool $aDate = false) {}

    public function description(): string
    {
        return self::DESCRIPTIONS[$this->chiffre->code] ?? '';
    }

    public function sourceLibelle(): string
    {
        return self::SOURCES[$this->source] ?? $this->source;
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
        if ($this->indisponible()) {
            return 'Aucune donnée importée pour ' . $this->moisCourant() . '.';
        }
        $precedent = $this->precedent();
        $adate = $this->aDate ? ' à date' : '';

        return match ($this->chiffre->code) {
            'tace' => 'Cible ' . $this->cible() . $this->ecart() . $precedent,
            'intercontrat' => 'Part des jours disponibles sans affectation' . $precedent,
            'conges' => 'Part des jours ouvrés' . ($this->aDate ? ', à date' : ''),
            'ca_produit' => ($this->aDate ? 'Mois en cours, à date' : 'Mois clos') . $precedent,
            'marge' => 'Sur le CA produit' . $adate . $precedent,
            'tjm_realise' => 'CA produit ÷ jours valorisés' . $precedent,
            'carnet' => 'Montant restant à produire sur les contrats',
            default => 'Échéances facturées dans le mois',
        };
    }

    /** Système d'où vient la donnée : les congés viennent de Float, le reste d'Everwin. */
    public function systeme(): string
    {
        return 'absences' === $this->source ? 'float' : 'everwin';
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

    /** @return list<string> */
    public function categories(): array
    {
        return array_map(static fn($p): string => self::libelleMois($p->mois), $this->chiffre->tendance);
    }

    /** @return list<string> */
    public function libellesMois(): array
    {
        return array_map(static fn($p): string => self::libelleMois($p->mois, true), $this->chiffre->tendance);
    }

    /** @return list<array<string, mixed>> */
    public function series(): array
    {
        $valeurs = array_map(static fn($p): ?float => null === $p->valeur ? null : (float) $p->valeur->enTexte(), $this->chiffre->tendance);
        $series = [['nom' => $this->chiffre->libelle, 'jeton' => '--chart-1', 'trait' => 'plein', 'valeurs' => $valeurs]];
        foreach ([['Cible', $this->chiffre->cibleMin], ['Cible haute', $this->chiffre->cibleMax]] as [$nom, $cible]) {
            if (null !== $cible) {
                $series[] = ['nom' => $nom, 'jeton' => '--chart-neutral', 'trait' => 'pointille', 'valeurs' => array_fill(0, \count($valeurs), (float) $cible->enTexte())];
            }
        }

        return $series;
    }

    /** @return ?array{string, string} titre et phrase lisible du terme du calcul qui demande une explication (maquette chiffre-bu-detail) */
    public function precision(): ?array
    {
        return match ($this->chiffre->code) {
            'tace' => ['Jours disponibles', 'Effectif × jours ouvrés écoulés, moins les congés (source Float).'],
            'intercontrat' => ['Jours disponibles', 'Effectif × jours ouvrés des semaines staffées, moins les congés (source Float).'],
            'conges' => ['Jours ouvrés de l\'effectif', 'Effectif × jours ouvrés écoulés (congés : source Float).'],
            default => null,
        };
    }

    public function aUneTendance(): bool
    {
        return array_any($this->chiffre->tendance, static fn($p): bool => null !== $p->valeur);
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
            \in_array($this->chiffre->code, ['ca_produit', 'carnet'], true) => [number_format($x / 1000, 0, ',', ' '), 'k€'],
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
        $point = $this->chiffre->tendance[\count($this->chiffre->tendance) - 2] ?? null;

        return null === $point || null === $point->valeur ? '' : ' · ' . self::MOIS_LONGS[(int) substr($point->mois, 5, 2) - 1] . ' : ' . $this->forme($point->valeur);
    }

    public function moisCourant(): string
    {
        $mois = $this->chiffre->tendance[\count($this->chiffre->tendance) - 1]->mois ?? '0000-01';

        return self::MOIS_LONGS[(int) substr($mois, 5, 2) - 1] . ' ' . substr($mois, 0, 4);
    }

    private static function libelleMois(string $cle, bool $long = false): string
    {
        $mois = (int) substr($cle, 5, 2);

        return $long ? self::MOIS_COURTS[$mois - 1] . ' ' . substr($cle, 0, 4) : self::MOIS_COURTS[$mois - 1];
    }
}
