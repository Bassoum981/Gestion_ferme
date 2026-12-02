<?php

namespace App\Exceptions\Domain;

use RuntimeException;

/**
 * Violation d'une règle métier (CLAUDE.md, sections 3 et 5).
 *
 * Levée par les Services, jamais par les composants. Son message est rédigé
 * en français pour l'utilisateur final : les composants Livewire (et la future API)
 * peuvent l'afficher tel quel.
 */
abstract class BusinessRuleException extends RuntimeException {}
