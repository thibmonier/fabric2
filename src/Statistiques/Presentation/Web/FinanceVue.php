<?php

declare(strict_types=1);

// Story: US-048

namespace App\Statistiques\Presentation\Web;

use App\Statistiques\Application\ConsulterFinance\Finance;
use App\Statistiques\Domain\MoisFinance;
use App\Statistiques\Domain\NiveauCible;
use App\Statistiques\Domain\Quantite;

/** Mise en forme française de l'écran Finance (k€, pourcentages, libellés de mois, séries des graphiques). Aucun calcul métier ici : tout vient du handler. */
final readonly class FinanceVue
{
    private const array MOIS_COURTS = ['janv.', 'févr.', 'mars', 'avr.', 'mai', 'juin', 'juil.', 'août', 'sept.', 'oct.', 'nov.', 'déc.'];
    private const array MOIS_LONGS = ['janvier', 'février', 'mars', 'avril', 'mai', 'juin', 'juillet', 'août', 'septembre', 'octobre', 'novembre', 'décembre'];

    public function __construct(public Finance $finance) {}

    public function estVide(): bool
    {
        return [] === $this->finance->lignes && null === $this->finance->caProduit && null === $this->finance->carnet && null === $this->finance->retard->montant;
    }

    /** « 143 k€ » (tuiles) : sans décimale au-dessus de 100 k€, une en dessous. */
    public function tuileKEuros(?Quantite $q): ?string
    {
        return null === $q ? null : $this->kEuros($q, (float) $q->enTexte() >= 100000 ? 0 : 1);
    }

    public function kEuros(?Quantite $q, int $decimales = 1): ?string
    {
        return null === $q ? null : number_format((float) $q->enTexte() / 1000, $decimales, ',', ' ') . ' k€';
    }

    public function euros(?Quantite $q): ?string
    {
        return null === $q ? null : number_format((float) $q->enTexte(), 0, ',', ' ') . ' €';
    }

    public function pourcentage(?Quantite $q): ?string
    {
        return null === $q ? null : number_format((float) $q->enTexte(), 1, ',', ' ') . ' %';
    }

    /** « −1,3 k€ » ou « +0,7 k€ » : le signe se lit, la couleur ne le porte pas seule. */
    public function ecart(?Quantite $q): ?string
    {
        return null === $q ? null : ($q->estNegatif() ? '−' : '+') . number_format(abs((float) $q->enTexte()) / 1000, 1, ',', ' ') . ' k€';
    }

    public function moisCourant(): string
    {
        return $this->moisLong($this->dernierMois()->periode->cle());
    }

    public function moisLong(string $cle): string
    {
        return self::MOIS_LONGS[(int) substr($cle, 5, 2) - 1] . ' ' . substr($cle, 0, 4);
    }

    /** @return list<string> */
    public function categories(): array
    {
        return array_map(static fn(MoisFinance $m): string => self::MOIS_COURTS[(int) $m->periode->debut->format('n') - 1] . ' ' . $m->periode->debut->format('y'), $this->finance->mois);
    }

    /** @return list<string> */
    public function libelles(): array
    {
        return array_map(fn(MoisFinance $m): string => $this->moisLong($m->periode->cle()), $this->finance->mois);
    }

    /** @return list<?float> les valeurs d'une série en k€, au dixième ; un mois sans donnée reste nul */
    public function serieCa(): array
    {
        return array_map(fn(MoisFinance $m): ?float => $this->enK($m->caProduit()), $this->finance->mois);
    }

    /** @return list<?float> */
    public function serieFacture(): array
    {
        return array_map(fn(MoisFinance $m): ?float => $this->enK($m->facture), $this->finance->mois);
    }

    /** @return list<?float> */
    public function serieAFacturer(): array
    {
        return array_map(fn(MoisFinance $m): ?float => $this->enK($m->aFacturer), $this->finance->mois);
    }

    /** @return list<float> la cible répétée sur chaque mois, vide sans cible ou quand un filtre rend la cible de la BU hors de propos */
    public function cible(bool $minimum): array
    {
        $valeur = $minimum ? $this->finance->cibleMin : $this->finance->cibleMax;
        $jugeable = null === $this->finance->filtres->client && null === $this->finance->filtres->type;

        return null === $valeur || !$jugeable ? [] : array_fill(0, \count($this->finance->mois), $this->enK($valeur) ?? 0.0);
    }

    public function libelleCible(): ?string
    {
        $f = $this->finance;

        return null === $f->cibleMin || null === $f->cibleMax || null !== $f->filtres->client || null !== $f->filtres->type ? null : 'cible de ' . number_format((float) $f->cibleMin->enTexte() / 1000, 0, ',', ' ') . ' à ' . $this->kEuros($f->cibleMax, 0);
    }

    public function moisDansLaCible(): ?string
    {
        $f = $this->finance;
        if (null === $this->libelleCible() || null === $f->cibleMin || null === $f->cibleMax) {
            return null;
        }
        $connus = array_filter(array_map(static fn(MoisFinance $m): ?Quantite => $m->caProduit(), $f->mois), static fn(?Quantite $q): bool => null !== $q);
        $dans = array_filter($connus, static fn(Quantite $q): bool => NiveauCible::DansLaCible === NiveauCible::evaluer($q, $f->cibleMin, $f->cibleMax));

        return [] === $connus ? null : \count($dans) . ' mois sur ' . \count($connus) . ' dans la cible de production';
    }

    public function totalProduit(): ?string
    {
        $total = array_sum(array_map(static fn(MoisFinance $m): float => (float) ($m->caProduit()?->enTexte() ?? 0), $this->finance->mois));

        return null === $this->finance->caProduit && 0.0 === $total ? null : $this->kEuros(Quantite::depuis(number_format($total, 2, '.', '')), 0);
    }

    public function totalAFacturer(): ?Quantite
    {
        $total = array_sum(array_map(static fn(MoisFinance $m): float => (float) ($m->aFacturer?->enTexte() ?? 0), $this->finance->mois));

        return $total > 0 ? Quantite::depuis(number_format($total, 2, '.', '')) : null;
    }

    public function etatNiveau(): string
    {
        return NiveauCible::SousLaCible === $this->finance->niveauCa ? 'a_surveiller' : 'sous_controle';
    }

    private function dernierMois(): MoisFinance
    {
        return $this->finance->mois[\count($this->finance->mois) - 1];
    }

    private function enK(?Quantite $q): ?float
    {
        return null === $q ? null : round((float) $q->enTexte() / 1000, 1);
    }
}
