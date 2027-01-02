<?php

declare(strict_types=1);

// Story: US-057

namespace App\Statistiques\Presentation\Web;

use App\Statistiques\Application\ConsulterDashboardProjets\ColonneProjets;
use App\Statistiques\Application\ConsulterDashboardProjets\DashboardProjets;
use App\Statistiques\Application\ConsulterDashboardProjets\LigneProjets;
use App\Statistiques\Domain\HorsNuage;
use App\Statistiques\Domain\PointMargeDerive;
use App\Statistiques\Domain\Quantite;
use App\Statistiques\Domain\SanteProjet;

/** Mise en forme française du dashboard Projets (jours, pourcentages, séries des graphiques). Aucun calcul métier ici : tout vient du handler. */
final readonly class DashboardProjetsVue
{
    public function __construct(public DashboardProjets $dashboard) {}

    public function estVide(): bool
    {
        return [] === $this->dashboard->lignes;
    }

    public function filtreActif(): bool
    {
        return $this->dashboard->filtres->estActif();
    }

    /** Résumé annoncé sous la barre de filtres (US-058) : le nombre de projets retenus. */
    public function resume(): string
    {
        $nombre = \count($this->dashboard->lignes);
        $projets = \sprintf('%d projet%s', $nombre, $nombre > 1 ? 's' : '');

        return $this->filtreActif() ? ($nombre > 0 ? $projets : $projets . ' · aucun ne correspond') : $projets . ' actifs';
    }

    /** Jours entiers comme l'accueil : « 3 354 j ». */
    public function jours(?Quantite $q): ?string
    {
        return null === $q ? null : number_format((float) $q->enTexte(), 0, ',', ' ') . ' j';
    }

    public function nombre(?Quantite $q): ?string
    {
        return null === $q ? null : number_format((float) $q->enTexte(), 0, ',', ' ');
    }

    public function pourcentage(?Quantite $q): ?string
    {
        return null === $q ? null : number_format((float) $q->enTexte(), 1, ',', ' ') . ' %';
    }

    /** « +12,5 % », « −0,8 % », « 0,0 % » : le signe se lit, la couleur ne le porte pas seule. */
    public function derive(?string $derive): ?string
    {
        if (null === $derive) {
            return null;
        }
        $nombre = (float) $derive;

        return ($nombre > 0 ? '+' : ($nombre < 0 ? '−' : '')) . number_format(abs($nombre), 1, ',', ' ') . ' %';
    }

    public function titreDerive(): string
    {
        $n = \count(array_filter($this->dashboard->lignes, fn(LigneProjets $l): bool => null !== $l->derive && (float) $l->derive > (float) $this->dashboard->seuils->rouge->enTexte()));
        $seuil = number_format((float) $this->dashboard->seuils->rouge->enTexte(), 0, ',', ' ');

        return match ($n) {
            0 => 'Aucun projet ne dépasse son budget de plus de ' . $seuil . ' %',
            1 => '1 projet dépasse son budget de plus de ' . $seuil . ' %',
            default => $n . ' projets dépassent leur budget de plus de ' . $seuil . ' %',
        };
    }

    /** @return list<LigneProjets> les projets dont la dérive est calculable, du pire au meilleur : le graphique ne suit pas le tri du tableau */
    public function parDerive(): array
    {
        $lignes = array_values(array_filter($this->dashboard->lignes, static fn(LigneProjets $l): bool => null !== $l->derive));
        usort($lignes, static fn(LigneProjets $a, LigneProjets $b): int => (float) $b->derive <=> (float) $a->derive ?: [$a->nom, $a->id] <=> [$b->nom, $b->id]);

        return $lignes;
    }

    public function sansDerive(): int
    {
        return \count($this->dashboard->lignes) - \count($this->parDerive());
    }

    /** @return list<string> */
    public function nomsDerive(): array
    {
        return array_map(static fn(LigneProjets $l): string => $l->nom, $this->parDerive());
    }

    /** @return list<float> */
    public function valeursDerive(): array
    {
        return array_map(static fn(LigneProjets $l): float => (float) $l->derive, $this->parDerive());
    }

    /** @return list<string> « Portail adhérents : +12,5 %, 360 jours pour 320 vendus » */
    public function detailsDerive(): array
    {
        return array_map(fn(LigneProjets $l): string => \sprintf('%s : %s, %s jours pour %s vendus', $l->nom, $this->derive($l->derive), $this->nombre($l->atterrissage), $this->nombre($l->vendu)), $this->parDerive());
    }

    /** @return list<string> colonne « Détail » du tableau de données du graphique de dérive */
    public function detailsTableauDerive(): array
    {
        return array_map(fn(LigneProjets $l): string => \sprintf('%s jours pour %s vendus', $this->nombre($l->atterrissage), $this->nombre($l->vendu)), $this->parDerive());
    }

    /** @return list<array{nom: string, derive: float, marge: float, critique: bool}> */
    public function points(): array
    {
        $critiques = [];
        foreach ($this->dashboard->lignes as $ligne) {
            $critiques[$ligne->id] = SanteProjet::Critique === $ligne->sante;
        }

        return array_map(static fn(PointMargeDerive $p): array => ['nom' => $p->nom, 'derive' => (float) $p->derive, 'marge' => (float) $p->marge->enTexte(), 'critique' => $critiques[$p->id] ?? false], $this->dashboard->nuage);
    }

    /** « 8 projets sur 12 » : les projets que le nuage place sur ceux qu'il devrait placer. */
    public function legendeNuage(): string
    {
        $places = \count($this->dashboard->nuage);

        return \sprintf('%d projet%s sur %d', $places, $places > 1 ? 's' : '', $places + \count($this->dashboard->horsNuage));
    }

    /** « 4 projets sans marge ou sans dérive connue » ; nul quand le nuage les place tous. */
    public function absentsDuNuage(): ?string
    {
        $absents = \count($this->dashboard->horsNuage);

        return 0 === $absents ? null : \sprintf('%d projet%s sans marge ou sans dérive connue', $absents, $absents > 1 ? 's' : '');
    }

    /** @return list<HorsNuage> */
    public function horsNuage(): array
    {
        return $this->dashboard->horsNuage;
    }

    /** @return array{orange: float, rouge: float} */
    public function seuils(): array
    {
        return ['orange' => (float) $this->dashboard->seuils->orange->enTexte(), 'rouge' => (float) $this->dashboard->seuils->rouge->enTexte()];
    }

    public function margeVendue(): ?float
    {
        return null === $this->dashboard->margeVendue ? null : (float) $this->dashboard->margeVendue->enTexte();
    }

    /**
     * Paramètres d'adresse qui conservent les filtres ; le tri d'une colonne s'y ajoute.
     *
     * @return array<string, ?string>
     */
    public function parametres(?ColonneProjets $colonne = null, ?bool $descendant = null): array
    {
        $f = $this->dashboard->filtres;
        $parametres = ['sante' => $f->sante?->code(), 'type' => $f->type, 'client' => $f->client, 'chefProjet' => $f->chefProjet];
        if (null !== $colonne) {
            $parametres += ['tri' => $colonne->value, 'ordre' => $descendant ? 'desc' : 'asc'];
        }

        return $parametres;
    }

    /**
     * Lien de tri d'une colonne : le sens s'inverse si elle est déjà triée, sinon la dérive et les quantités partent du plus grand, le nom de A à Z.
     *
     * @return array<string, ?string>
     */
    public function lienTri(ColonneProjets $colonne): array
    {
        $courante = $this->dashboard->tri === $colonne;

        return $this->parametres($colonne, $courante ? !$this->dashboard->descendant : ColonneProjets::Nom !== $colonne);
    }

    public function sens(ColonneProjets $colonne): ?string
    {
        return $this->dashboard->tri === $colonne ? ($this->dashboard->descendant ? 'descendant' : 'ascendant') : null;
    }

    /** « 1 critique », « 3 critiques » : le nombre est écrit avec son libellé. */
    public function criticites(): string
    {
        return $this->dashboard->repartition->critiques . (1 === $this->dashboard->repartition->critiques ? ' critique' : ' critiques');
    }

    public function nonEvalues(): ?string
    {
        $n = $this->dashboard->repartition->nonEvalues;

        return 0 === $n ? null : $n . (1 === $n ? ' non évalué' : ' non évalués');
    }

    /** Note de la tuile « Atterrissage total » : le vendu, la dérive, et les projets laissés de côté faute de reste à faire. */
    public function noteAtterrissage(): ?string
    {
        $a = $this->dashboard->atterrissage;
        if (null === $a->vendu) {
            return $a->sansResteAFaire > 0 ? $a->sansResteAFaire . ' sans reste à faire saisi' : null;
        }
        $note = $this->nombre($a->vendu) . ' vendus · dérive de ' . $this->derive($this->dashboard->deriveTotale);

        return $note . ($a->sansResteAFaire > 0 ? ' · ' . $a->sansResteAFaire . (1 === $a->sansResteAFaire ? ' projet sans reste à faire saisi' : ' projets sans reste à faire saisi') : '');
    }
}
