<?php

namespace App\Enums;

/**
 * Exports CSV du tableau de bord (admin). La valeur sert dans l'URL et le nom du fichier.
 */
enum ExportType: string
{
    case Revenues = 'recettes';
    case Expenses = 'depenses';
    case InventoryMovements = 'intrants';
    case EggCollections = 'collectes';
    case Batches = 'lots';
    case Animals = 'ruminants';
    case AnimalEvents = 'ruminants-evenements';

    public function label(): string
    {
        return match ($this) {
            self::Revenues => 'Recettes',
            self::Expenses => 'Dépenses',
            self::InventoryMovements => "Mouvements d'intrants",
            self::EggCollections => "Collectes d'œufs",
            self::Batches => 'Lots de volailles (synthèse de la période)',
            self::Animals => 'Ruminants : fiches (état actuel, sans période)',
            self::AnimalEvents => 'Ruminants : événements',
        };
    }

    /**
     * @return list<string>
     */
    public function headers(): array
    {
        return match ($this) {
            self::Revenues => ['Numéro', 'Date', 'Client', 'Objet', 'Libellé', 'Quantité', 'Montant dû (FCFA)', 'Encaissé (FCFA)', 'Reste dû (FCFA)', 'Imputation', 'Annulée', "Motif d'annulation"],
            self::Expenses => ['Date', 'Catégorie', 'Fournisseur', 'Description', 'Montant (FCFA)', 'Imputation', "Achat d'intrant"],
            self::InventoryMovements => ['Date', 'Intrant', 'Unité', 'Type', 'Quantité', 'Valeur (FCFA)', 'Imputation', 'Motif'],
            self::EggCollections => ['Date', 'Lot', 'Espèce', 'Collectés', 'Cassés', 'Bons'],
            self::Batches => ['Lot', 'Espèce', 'Bâtiment', 'Destination', 'Statut', 'Début', 'Effectif initial', 'Mortalités (période)', 'Sorties (période)', 'Effectif en fin de période', 'Œufs collectés (période)'],
            self::Animals => ['Boucle', 'Nom', 'Espèce', 'Cheptel', 'Sexe', 'Race', 'Naissance', 'Origine', 'Achat', "Prix d'achat (FCFA)", 'Statut', 'Sortie', 'Dernier poids (kg)', 'Date de la pesée'],
            self::AnimalEvents => ['Date', 'Boucle', 'Espèce', 'Type', 'Valeur', 'Détails'],
        };
    }

    /**
     * L'export ignore-t-il la période ? (fiches : photographie du cheptel au jour de l'export)
     */
    public function isSnapshot(): bool
    {
        return $this === self::Animals;
    }
}
