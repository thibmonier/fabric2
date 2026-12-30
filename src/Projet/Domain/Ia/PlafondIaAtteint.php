<?php

declare(strict_types=1);

// Story: US-025

namespace App\Projet\Domain\Ia;

/** Plafond d'appels du jour atteint (aucun appel envoyé). */
final class PlafondIaAtteint extends \RuntimeException {}
