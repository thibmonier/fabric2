<?php

declare(strict_types=1);

// Story: US-002, US-005

namespace App\Integration\Domain;

/** Port : garde le fichier déposé hors webroot, sous un nom généré, le temps du traitement. */
interface StockageFichiers
{
    /** SHA-256 du contenu (hexadécimal) : l'identité d'un lot, quel que soit son nom. */
    public function empreinte(string $chemin): string;

    /** @return string l'emplacement du fichier conservé */
    public function conserver(string $cheminTemporaire): string;

    public function supprimer(string $emplacement): void;
}
