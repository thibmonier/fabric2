<?php

declare(strict_types=1);

// Story: US-002

namespace App\Integration\Domain;

/** Port : garde le fichier déposé hors webroot, sous un nom généré, le temps du traitement. */
interface StockageFichiers
{
    /** @return string l'emplacement du fichier conservé */
    public function conserver(string $cheminTemporaire): string;

    public function supprimer(string $emplacement): void;
}
