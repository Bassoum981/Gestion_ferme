<?php

use Illuminate\Support\Facades\Schedule;

/*
|--------------------------------------------------------------------------
| Tâches planifiées
|--------------------------------------------------------------------------
|
| Exécutées en production par « schedule:work » (processus supervisord du conteneur).
| Horaires en UTC (= heure de Bamako), la nuit pour ne pas gêner la saisie.
| onOneServer() : sans effet avec un seul conteneur, mais évite les doublons si
| l'application passe un jour sur plusieurs répliques (verrou dans le cache partagé).
|
*/

// Sauvegarde quotidienne de la base et des justificatifs, copiée hors du VPS (section 8).
// Le nettoyage passe d'abord pour libérer l'espace selon la rotation de config/backup.php.
Schedule::command('backup:clean')->dailyAt('01:00')->onOneServer()->withoutOverlapping();
Schedule::command('backup:run')->dailyAt('01:30')->onOneServer()->withoutOverlapping();

// Contrôle de santé : alerte si la dernière sauvegarde a plus d'un jour ou si le stockage déborde.
Schedule::command('backup:monitor')->dailyAt('07:00')->onOneServer();
