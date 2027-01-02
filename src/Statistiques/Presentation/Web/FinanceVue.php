<?php

declare(strict_types=1);

// Story: US-048, US-051

namespace App\Statistiques\Presentation\Web;

use App\Statistiques\Application\ConsulterFinance\Finance;
use App\Statistiques\Domain\EcheanceAEmettre;
use App\Statistiques\Domain\MoisFinance;
use App\Statistiques\Domain\NiveauCible;
use App\Statistiques\Domain\PeriodeFinance;
use App\Statistiques\Domain\Quantite;

/** Mise en forme française de l'écran Finance (k€, pourcentages, libellés de mois, séries des graphiques). Aucun calcul métier ici : tout vient du handler. */
final readonly class FinanceVue
{
    private const array MOIS_COURTS = ['janv.', 'févr.', 'mars', 'avr.', 'mai', 'juin', 'juil.', 'août', 'sept.', 'oct.', 'nov.', 'déc.'];
    private const array MOIS_LONGS = ['janvier', 'février', 'mars', 'avril', 'mai', 'juin', 'juillet', 'août', 'septembre', 'octobre', 'novembre', 'décembre'];

    public function __construct(public Finance $finance) {}

    /** Résumé annoncé sous la barre de filtres (US-058) : projets sous contrat retenus et période. */
    public function resume(): string
    {
        $nombre = \count($this->finance->lignes);

        return \sprintf('%d projet%s · %s', $nombre, $nombre > 1 ? 's' : '', $this->finance->filtres->periode->libelle());
    }

    /** Un filtre de client, de type ou de chef de projet qui ne retient aucun projet (la période seule ne cache rien). */
    public function aucunResultat(): bool
    {
        return $this->finance->filtres->estActif() && $this->estVide();
    }

    public function estVide(): bool
    {
        return [] === $this->finance->lignes && null === $this->finance->caProduit && null === $this->finance->carnet && null === $this->finance->retard->montant;
    }

    /**
     * Motif du masquage du CA produit et du reste à facturer : ce ne sont pas des coûts, le texte des coûts (`finance.masque`) reste sous la marge.
     * Le CA produit reste masqué à l'administrateur par décision du PO du 01/01/2027.
     */
    public function motifCaProduit(): ?string
    {
        return null === $this->finance->masque ? null : 'Masqué : le CA produit est réservé au directeur de projets.';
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

    /** « −13,1 k€ » : un montant perdu se lit avec son signe (jamais la couleur seule), comme sur l'accueil. */
    public function perdu(?Quantite $q): ?string
    {
        return null === $q ? null : '−' . $this->kEuros($q);
    }

    /** « −8,0 pts » : l'écart de marge d'un projet sous sa marge vendue (écart positif dans la ligne, affiché en perte). */
    public function ecartPoints(?Quantite $q): ?string
    {
        return null === $q ? null : '−' . number_format(abs((float) $q->enTexte()), 1, ',', ' ') . ' pts';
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
        // L'année s'écrit sous le premier mois et sous chaque janvier : douze mois tiennent sur l'axe, sans perdre le repère.
        return array_map(static function (MoisFinance $m, int $rang): string {
            $numero = (int) $m->periode->debut->format('n');

            return self::MOIS_COURTS[$numero - 1] . (0 === $rang || 1 === $numero ? ' · ' . $m->periode->debut->format('y') : '');
        }, $this->finance->mois, array_keys($this->finance->mois));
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

    /** @return ?array{nom: string, jeton: string, min: float, max: float} la bande de cible des colonnes du CA, absente quand la cible ne se juge pas */
    public function bandeCible(): ?array
    {
        $min = $this->cible(true)[0] ?? null;
        $max = $this->cible(false)[0] ?? null;

        return null === $min || null === $max ? null : ['nom' => 'Cible de ' . number_format($min, 0, ',', ' ') . ' à ' . number_format($max, 0, ',', ' ') . ' k€', 'jeton' => '--chart-3', 'min' => $min, 'max' => $max];
    }

    /** @return list<string> « ▲ » au-dessus de chaque mois sous la cible, vide quand la cible ne se juge pas ; le signe dit l'état, la couleur ne le porte pas seule */
    public function reperesCa(): array
    {
        $f = $this->finance;
        if (null === $this->bandeCible() || null === $f->cibleMin || null === $f->cibleMax) {
            return [];
        }

        return array_map(static fn(MoisFinance $m): string => null !== $m->caProduit() && NiveauCible::SousLaCible === NiveauCible::evaluer($m->caProduit(), $f->cibleMin, $f->cibleMax) ? '▲' : '', $f->mois);
    }

    /** « ◆ 10/01 · 8 jours de retard » pour une date passée (le losange dit le retard sans la couleur), « 29/01 » sinon. */
    public function echeance(EcheanceAEmettre $e): string
    {
        $jour = $e->date->format('d/m');

        return 0 === $e->joursRetard ? $jour : '◆ ' . $jour . ' · ' . $e->joursRetard . ($e->joursRetard > 1 ? ' jours' : ' jour') . ' de retard';
    }

    /** « 5 clients font 61 % de l’activité », « 1 client fait 100 % de l’activité » ; sans contrat actif, le titre du bloc. */
    public function titrePoids(): string
    {
        $poids = $this->finance->poids;

        return $poids->estVide() ? 'Poids des clients' : $poids->nombre . (1 === $poids->nombre ? ' client fait ' : ' clients font ') . $poids->partCumulee . ' % de l’activité';
    }

    public function filtreActif(): bool
    {
        $filtres = $this->finance->filtres;

        return PeriodeFinance::DouzeMois !== $filtres->periode || $filtres->estActif();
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
