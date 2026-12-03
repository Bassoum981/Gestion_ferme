<?php

namespace App\Models\Concerns;

use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * Journal d'audit des données métier (CLAUDE.md, section 8 : « journal d'activité
 * sur toutes les modifications de données métier »).
 *
 * Réglages communs à tous les modèles métier :
 * - seuls les attributs $fillable sont tracés (jamais de colonnes techniques), plus ceux que
 *   le modèle déclare dans activityLogExtra() (statuts, montants fixés par les services) ;
 * - seules les valeurs modifiées sont enregistrées (avant / après), pas tout le modèle ;
 * - aucune entrée vide si rien de suivi n'a changé ;
 * - log_name = nom de la table, pour filtrer le journal par domaine.
 *
 * Les secrets (password, remember_token) sont exclus globalement dans config/activitylog.php.
 * Un modèle peut exclure d'autres attributs via la méthode activityLogExcept().
 * L'auteur (causer) est l'utilisateur connecté, résolu automatiquement par le package.
 */
trait LogsBusinessActivity
{
    use LogsActivity;

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logFillable()
            ->logOnly($this->activityLogExtra())
            ->logExcept($this->activityLogExcept())
            ->logOnlyDirty()
            ->dontLogEmptyChanges()
            ->useLogName($this->getTable());
    }

    /**
     * Attributs fillable à ne pas tracer pour ce modèle (bruit ou préférences sans valeur d'audit).
     *
     * @return list<string>
     */
    protected function activityLogExcept(): array
    {
        return [];
    }

    /**
     * Attributs non assignables à tracer quand même : ceux que seul un service fixe
     * (forceFill), comme le statut ou les montants d'une vente.
     *
     * @return list<string>
     */
    protected function activityLogExtra(): array
    {
        return [];
    }
}
