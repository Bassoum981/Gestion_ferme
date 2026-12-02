<?php

namespace App\Policies;

/**
 * Produits (paramétrage) : gérés par l'admin uniquement (permission settings.manage).
 * La consultation du stock de produits (stock.view) sera traitée au sprint 7.
 */
class ProductPolicy extends SettingsPolicy {}
