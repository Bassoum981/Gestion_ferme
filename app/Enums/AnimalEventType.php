<?php

namespace App\Enums;

/**
 * Événement de la vie d'un animal (CLAUDE.md, section 4.5).
 * `slaughter` (abattage) s'ajoute à la liste du cahier des charges : sortie autre que vente et mort.
 */
enum AnimalEventType: string
{
    case Weighing = 'weighing';
    case Vaccination = 'vaccination';
    case Treatment = 'treatment';
    case Birth = 'birth';
    case Transfer = 'transfer';
    case Death = 'death';
    case Slaughter = 'slaughter';
    case Note = 'note';

    public function label(): string
    {
        return match ($this) {
            self::Weighing => 'Pesée',
            self::Vaccination => 'Vaccination',
            self::Treatment => 'Traitement',
            self::Birth => 'Naissance',
            self::Transfer => 'Transfert',
            self::Death => 'Mort',
            self::Slaughter => 'Abattage',
            self::Note => 'Note',
        };
    }

    /**
     * Événement qui fait sortir l'animal du cheptel (fiche close).
     */
    public function isExit(): bool
    {
        return in_array($this, [self::Death, self::Slaughter], true);
    }

    /**
     * Statut pris par l'animal après un événement de sortie.
     */
    public function exitStatus(): ?AnimalStatus
    {
        return match ($this) {
            self::Death => AnimalStatus::Dead,
            self::Slaughter => AnimalStatus::Slaughtered,
            default => null,
        };
    }

    /**
     * Événements dont la saisie n'a qu'un texte libre obligatoire (produit, soin, note).
     */
    public function requiresDetails(): bool
    {
        return in_array($this, [self::Vaccination, self::Treatment, self::Note], true);
    }
}
