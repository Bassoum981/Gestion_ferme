<?php

namespace App\Policies;

/**
 * Catégories de dépenses : gérées par l'admin uniquement (permission settings.manage).
 */
class ExpenseCategoryPolicy extends SettingsPolicy {}
