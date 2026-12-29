<?php

declare(strict_types=1);

// Story: US-002, US-009

namespace App\Integration\Domain;

/** Validation d'une ligne : la première anomalie suffit, la ligne est écartée et les autres continuent (CA-5). */
final class ValidateurLigne
{
    public function verifier(TypeObjet $type, LigneImport $ligne): ?ProblemeLigne
    {
        if ('' === $ligne->cleSource()) {
            return new ProblemeLigne($ligne->numero, TypeAnomalie::Format, \sprintf('Colonne « %s » : valeur obligatoire manquante.', TypeObjet::CLE));
        }

        foreach ($type->champs() as $champ => $regle) {
            $probleme = $this->controler($ligne, $champ, $regle);
            if (null !== $probleme) {
                return $probleme;
            }
        }

        return $this->coherence($type, $ligne);
    }

    /** Règles entre colonnes : une échéance facturée ou encaissée porte sa date de facturation (US-009 CA-5). */
    private function coherence(TypeObjet $type, LigneImport $ligne): ?ProblemeLigne
    {
        $facturee = \in_array($ligne->valeur('statut'), ['facturee', 'encaissee'], true);
        if (TypeObjet::Echeances !== $type || !$facturee || '' !== $ligne->valeur('date_facturation')) {
            return null;
        }

        return new ProblemeLigne($ligne->numero, TypeAnomalie::Valeur, 'Colonne « date_facturation » : obligatoire pour une échéance facturée ou encaissée.');
    }

    private function controler(LigneImport $ligne, string $champ, Regle $regle): ?ProblemeLigne
    {
        try {
            $regle->controler($ligne->valeur($champ));
        } catch (\InvalidArgumentException $erreur) {
            return $this->probleme($ligne, TypeAnomalie::Format, $champ, $erreur);
        } catch (\RangeException $erreur) {
            return $this->probleme($ligne, TypeAnomalie::Valeur, $champ, $erreur);
        }

        return null;
    }

    private function probleme(LigneImport $ligne, TypeAnomalie $type, string $champ, \Throwable $erreur): ProblemeLigne
    {
        return new ProblemeLigne($ligne->numero, $type, \sprintf('Colonne « %s » : %s.', $champ, rtrim($erreur->getMessage(), '.')));
    }
}
