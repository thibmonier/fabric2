<?php

declare(strict_types=1);

// Story: US-025

namespace App\Projet\Domain\Ia;

/** Le fournisseur d'IA est indisponible ou a refusé la demande (jamais de contenu ni de clé dans le message). */
final class FournisseurIndisponible extends \RuntimeException {}
