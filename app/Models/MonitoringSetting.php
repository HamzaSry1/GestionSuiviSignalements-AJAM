<?php

namespace App\Models;

use Database\Factories\MonitoringSettingFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * Réglages du module de monitoring : ce qui est enregistré et comment le tableau de bord l'affiche.
 *
 * Une seule ligne en base, modifiée par les administrateurs depuis le panneau « Contrôle ».
 * Tant qu'aucun réglage n'a été enregistré, les valeurs par défaut s'appliquent.
 *
 * @property int $id
 * @property bool $enabled Interrupteur général : rien n'est enregistré quand il est coupé.
 * @property array<string, bool> $sections Sections du tableau de bord affichées et enregistrées.
 * @property int $refresh_seconds Rafraîchissement automatique du tableau de bord (0 : désactivé).
 * @property int $retention_days Les événements plus anciens sont supprimés.
 * @property int $slow_request_ms Une page plus lente que ce seuil est comptée comme lente.
 * @property int $slow_query_ms Une requête SQL plus lente que ce seuil est enregistrée.
 * @property int|null $updated_by Dernier administrateur à avoir modifié les réglages.
 *
 * @author Hamza SRAIDI
 */
class MonitoringSetting extends Model
{
    /** @use HasFactory<MonitoringSettingFactory> */
    use HasFactory;

    /** Sections du tableau de bord, dans l'ordre d'affichage. */
    public const SECTIONS = ['activity', 'performance', 'errors', 'security', 'server'];

    /** Choix proposés pour le rafraîchissement automatique, en secondes (0 : désactivé). */
    public const REFRESH_CHOICES = [0, 10, 30, 60, 300];

    /** Colonnes qu'on peut remplir en masse. */
    protected $fillable = ['enabled', 'sections', 'refresh_seconds', 'retention_days', 'slow_request_ms', 'slow_query_ms', 'updated_by'];

    /**
     * Conversions automatiques des colonnes (booléen, tableau JSON, entiers).
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'enabled' => 'boolean',
            'sections' => 'array',
            'refresh_seconds' => 'integer',
            'retention_days' => 'integer',
            'slow_request_ms' => 'integer',
            'slow_query_ms' => 'integer',
        ];
    }

    /**
     * Les réglages enregistrés, ou les valeurs par défaut s'il n'y en a pas encore.
     */
    public static function current(): self
    {
        return self::query()->first() ?? new self(self::defaults());
    }

    /**
     * Valeurs par défaut : module actif, toutes les sections, rafraîchissement toutes les 30 secondes,
     * conservation 14 jours, page lente au-delà d'1 seconde, requête SQL lente au-delà de 100 ms.
     *
     * @return array{enabled: bool, sections: array<string, bool>, refresh_seconds: int, retention_days: int, slow_request_ms: int, slow_query_ms: int}
     */
    public static function defaults(): array
    {
        return [
            'enabled' => true,
            'sections' => array_fill_keys(self::SECTIONS, true),
            'refresh_seconds' => 30,
            'retention_days' => 14,
            'slow_request_ms' => 1000,
            'slow_query_ms' => 100,
        ];
    }

    /** Vrai si la section est affichée sur le tableau de bord (et ses données enregistrées). */
    public function shows(string $section): bool
    {
        return (bool) ($this->sections[$section] ?? true);
    }

    /** Vrai si les événements de la section sont enregistrés en ce moment (module actif et section affichée). */
    public function records(string $section): bool
    {
        return $this->enabled && $this->shows($section);
    }
}
