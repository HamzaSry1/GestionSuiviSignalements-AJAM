<?php

namespace App\Services;

use App\Enums\MonitoringEntryType;
use App\Models\MonitoringEntry;
use App\Models\MonitoringSetting;
use App\Models\SpreadsheetSubmission;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Foundation\Application;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Chiffres de la page Monitoring, une méthode par section (activité, performances, erreurs, sécurité,
 * serveur), lus dans le journal de monitoring et dans les tables de l'application.
 *
 * Tous les chiffres portent sur la période choisie en haut de la page (1 h, 24 h, 7 j ou 30 j).
 *
 * @author Hamza SRAIDI
 */
class MonitoringDashboard
{
    /** Périodes proposées : clé => [durée en minutes, largeur d'une barre du graphique en minutes]. */
    public const PERIODS = [
        '1h' => [60, 5],
        '24h' => [1440, 60],
        '7d' => [10080, 1440],
        '30d' => [43200, 1440],
    ];

    /** Un utilisateur est compté « en ligne » si sa session a servi dans ce nombre de minutes. */
    private const ONLINE_MINUTES = 5;

    /** Début de la période affichée. */
    private Carbon $since;

    /**
     * Une période inconnue est remplacée par 24h.
     */
    public function __construct(private string $period = '24h')
    {
        $this->period = array_key_exists($period, self::PERIODS) ? $period : '24h';
        $this->since = now()->subMinutes(self::PERIODS[$this->period][0]);
    }

    /**
     * La période affichée (1h, 24h, 7d ou 30d).
     */
    public function period(): string
    {
        return $this->period;
    }

    /**
     * Les données de chaque section affichée, dans l'ordre de la page ; les sections masquées ne sont pas calculées.
     *
     * @return array<string, mixed>
     */
    public function sections(MonitoringSetting $settings): array
    {
        return collect(MonitoringSetting::SECTIONS)
            ->filter(fn (string $section): bool => $settings->shows($section))
            ->mapWithKeys(fn (string $section): array => [$section => match ($section) {
                'activity' => $this->activity(),
                'performance' => $this->performance($settings),
                'errors' => $this->errors(),
                'security' => $this->security(),
                'server' => $this->server(),
            }])
            ->all();
    }

    /**
     * Activité : utilisateurs en ligne, pages vues, visiteurs, connexions, soumissions, graphiques et
     * utilisateurs les plus actifs.
     *
     * @return array{online: Collection<int, User>, requests: int, visitors: int, logins: int, submissions: int, chart: list<array{label: string, value: int}>, top_users: Collection<int, object>, submissions_chart: list<array{label: string, value: int}>}
     */
    public function activity(): array
    {
        $requests = $this->entries(MonitoringEntryType::Request);

        $topUsers = (clone $requests)->whereNotNull('user_id')
            ->select('user_id', DB::raw('count(*) as hits'), DB::raw('max(created_at) as last_seen'))
            ->groupBy('user_id')->orderByDesc('hits')->limit(6)->toBase()->get();
        $names = User::query()->with('organizationUnit')->whereIn('id', $topUsers->pluck('user_id'))->get()->keyBy('id');

        return [
            'online' => $this->onlineUsers(),
            'requests' => (clone $requests)->count(),
            'visitors' => (clone $requests)->whereNotNull('user_id')->distinct()->count('user_id'),
            'logins' => $this->entries(MonitoringEntryType::Login)->count(),
            'submissions' => SpreadsheetSubmission::query()->where('submitted_at', '>=', $this->since)->count(),
            'chart' => $this->timeline($requests),
            'top_users' => $topUsers->map(fn (object $row): object => (object) [
                'user' => $names->get($row->user_id),
                'hits' => (int) $row->hits,
                'last_seen' => Carbon::parse($row->last_seen),
            ])->filter(fn (object $row): bool => $row->user !== null)->values(),
            'submissions_chart' => $this->timeline(SpreadsheetSubmission::query()->where('submitted_at', '>=', $this->since), 'submitted_at'),
        ];
    }

    /**
     * Performances : temps de réponse moyen et 95e centile, pages lentes, routes les plus lentes,
     * requêtes SQL lentes et graphique des temps de réponse.
     *
     * @return array<string, mixed>
     */
    public function performance(MonitoringSetting $settings): array
    {
        $requests = $this->entries(MonitoringEntryType::Request);
        $count = (clone $requests)->count();

        return [
            'count' => $count,
            'average' => (int) round((float) (clone $requests)->avg('duration_ms')),
            'p95' => $count === 0 ? 0 : (int) (clone $requests)->orderBy('duration_ms')
                ->offset((int) floor(($count - 1) * 0.95))->limit(1)->value('duration_ms'),
            'slow' => (clone $requests)->where('duration_ms', '>=', $settings->slow_request_ms)->count(),
            'server_errors' => (clone $requests)->where('status', '>=', 500)->count(),
            'threshold' => $settings->slow_request_ms,
            'query_threshold' => $settings->slow_query_ms,
            'routes' => (clone $requests)
                ->select('label', DB::raw('count(*) as hits'), DB::raw('avg(duration_ms) as average'), DB::raw('max(duration_ms) as slowest'))
                ->groupBy('label')->orderByDesc('average')->limit(8)->toBase()->get(),
            'queries' => $this->entries(MonitoringEntryType::SlowQuery)
                ->select('label', DB::raw('count(*) as hits'), DB::raw('max(duration_ms) as slowest'), DB::raw('max(created_at) as last_seen'))
                ->groupBy('label')->orderByDesc('slowest')->limit(8)->toBase()->get(),
            'chart' => $this->timeline($requests, 'created_at', 'avg(duration_ms)'),
        ];
    }

    /**
     * Erreurs : nombre d'erreurs, réponses 5xx, dernières erreurs et erreurs regroupées par classe.
     *
     * @return array{count: int, server_errors: int, latest: Collection<int, MonitoringEntry>, by_class: Collection<int, object>}
     */
    public function errors(): array
    {
        $errors = $this->entries(MonitoringEntryType::Exception);

        return [
            'count' => (clone $errors)->count(),
            'server_errors' => $this->entries(MonitoringEntryType::Request)->where('status', '>=', 500)->count(),
            'latest' => (clone $errors)->with('user')->latest('created_at')->latest('id')->limit(10)->get(),
            'by_class' => (clone $errors)->select('label', DB::raw('count(*) as hits'))
                ->groupBy('label')->orderByDesc('hits')->limit(5)->toBase()->get(),
        ];
    }

    /**
     * Sécurité : connexions échouées, comptes bloqués, requêtes refusées (429 trop de requêtes, 403 interdit),
     * comptes en attente de validation, adresses IP les plus en échec et derniers événements.
     *
     * @return array<string, mixed>
     */
    public function security(): array
    {
        $failed = $this->entries(MonitoringEntryType::FailedLogin);

        return [
            'failed' => (clone $failed)->count(),
            'lockouts' => $this->entries(MonitoringEntryType::Lockout)->count(),
            'throttled' => $this->entries(MonitoringEntryType::Request)->where('status', 429)->count(),
            'forbidden' => $this->entries(MonitoringEntryType::Request)->where('status', 403)->count(),
            'pending' => User::query()->whereNull('approved_at')->where('is_admin', false)->latest()->get(),
            'top_ips' => (clone $failed)->whereNotNull('ip')
                ->select('ip', DB::raw('count(*) as hits'), DB::raw('max(created_at) as last_seen'))
                ->groupBy('ip')->orderByDesc('hits')->limit(5)->toBase()->get(),
            'latest' => (clone $failed)->latest('created_at')->latest('id')->limit(8)->get(),
        ];
    }

    /**
     * Serveur : versions de PHP et Laravel, environnement, mode debug, système, mémoire, espace disque,
     * taille de la base, OPcache, cache, sessions, file d'attente et taille du journal de monitoring.
     *
     * @return array<string, mixed>
     */
    public function server(): array
    {
        $database = config('database.connections.'.config('database.default'));
        $databaseSize = ($database['driver'] ?? null) === 'sqlite' && is_file($database['database'])
            ? array_sum(array_map(fn (string $file): int => is_file($file) ? (int) filesize($file) : 0, [$database['database'], $database['database'].'-wal']))
            : null;
        $opcache = function_exists('opcache_get_status') ? @opcache_get_status(false) : false;
        $diskTotal = @disk_total_space(base_path()) ?: null;
        $diskFree = @disk_free_space(base_path()) ?: null;
        $load = function_exists('sys_getloadavg') ? @sys_getloadavg() : false;

        return [
            'php' => PHP_VERSION,
            'laravel' => Application::VERSION,
            'environment' => app()->environment(),
            'debug' => (bool) config('app.debug'),
            'os' => PHP_OS_FAMILY,
            'load' => $load === false ? null : $load,
            'memory_limit' => ini_get('memory_limit'),
            'memory_peak' => $this->fileSize(memory_get_peak_usage(true)),
            'disk_total' => $diskTotal ? $this->fileSize($diskTotal) : null,
            'disk_free' => $diskFree ? $this->fileSize($diskFree) : null,
            'disk_used_percent' => $diskTotal && $diskFree ? (int) round(100 - $diskFree / $diskTotal * 100) : null,
            'database_driver' => $database['driver'] ?? '?',
            'database_size' => $databaseSize === null ? null : $this->fileSize($databaseSize),
            'opcache' => is_array($opcache) && ($opcache['opcache_enabled'] ?? false),
            'opcache_hit_rate' => is_array($opcache) ? round((float) ($opcache['opcache_statistics']['opcache_hit_rate'] ?? 0), 1) : null,
            'cache_store' => config('cache.default'),
            'session_driver' => config('session.driver'),
            'queue' => config('queue.default'),
            'jobs_pending' => rescue(fn (): int => DB::table('jobs')->count(), null, false),
            'jobs_failed' => rescue(fn (): int => DB::table('failed_jobs')->count(), null, false),
            'entries' => MonitoringEntry::query()->count(),
            'oldest_entry' => MonitoringEntry::query()->min('created_at'),
            'time' => now(),
        ];
    }

    /**
     * Taille en octets écrite pour un humain (1,5 Go). Number::fileSize() a besoin de l'extension intl, absente ici.
     */
    private function fileSize(int|float $bytes): string
    {
        $units = ['o', 'Ko', 'Mo', 'Go', 'To'];
        $power = $bytes > 0 ? min((int) floor(log($bytes, 1024)), count($units) - 1) : 0;

        return number_format($bytes / 1024 ** $power, $power === 0 ? 0 : 1, ',', ' ').' '.$units[$power];
    }

    /**
     * Utilisateurs dont la session a servi ces dernières minutes (seulement si les sessions sont stockées en base).
     *
     * @return Collection<int, User>
     */
    private function onlineUsers(): Collection
    {
        if (config('session.driver') !== 'database') {
            return collect();
        }

        $ids = DB::table(config('session.table', 'sessions'))
            ->whereNotNull('user_id')
            ->where('last_activity', '>=', now()->subMinutes(self::ONLINE_MINUTES)->getTimestamp())
            ->distinct()->pluck('user_id');

        return User::query()->with('organizationUnit')->whereIn('id', $ids)->orderBy('name')->get();
    }

    /**
     * Les événements d'un type sur la période affichée.
     *
     * @return Builder<MonitoringEntry>
     */
    private function entries(MonitoringEntryType $type): Builder
    {
        return MonitoringEntry::query()->ofType($type)->where('created_at', '>=', $this->since);
    }

    /**
     * Valeurs d'une requête par tranche de temps de la période (une barre du graphique), tranches vides comprises.
     *
     * @param  Builder<covariant \Illuminate\Database\Eloquent\Model>  $query
     * @return list<array{label: string, value: int}>
     */
    private function timeline(Builder $query, string $column = 'created_at', string $aggregate = 'count(*)'): array
    {
        [$minutes, $bucket] = self::PERIODS[$this->period];
        // Les lignes sont groupées par jour, heure ou minute en SQL, puis rassemblées dans les tranches du graphique.
        $prefix = $bucket >= 1440 ? 10 : ($bucket >= 60 ? 13 : 16);
        $rows = (clone $query)->toBase()
            ->selectRaw("substr($column, 1, $prefix) as slot, $aggregate as value, count(*) as weight")
            ->groupBy('slot')->get();

        $start = $this->since->copy()->startOfMinute();
        $start->subMinutes(($start->hour * 60 + $start->minute) % $bucket);
        $buckets = [];
        for ($time = $start->copy(); $time <= now(); $time->addMinutes($bucket)) {
            $buckets[$time->format('Y-m-d H:i')] = ['label' => $time->format($bucket >= 1440 ? 'd/m' : 'H:i'), 'sum' => 0.0, 'weight' => 0];
        }

        foreach ($rows as $row) {
            $time = Carbon::parse(str_pad($row->slot, 16, $prefix === 10 ? ' 00:00' : ':00'));
            $time->subMinutes(($time->hour * 60 + $time->minute) % $bucket);
            $key = $time->format('Y-m-d H:i');
            if (isset($buckets[$key])) {
                $buckets[$key]['sum'] += $aggregate === 'count(*)' ? (float) $row->value : (float) $row->value * $row->weight;
                $buckets[$key]['weight'] += (int) $row->weight;
            }
        }

        return array_values(array_map(fn (array $bucket): array => [
            'label' => $bucket['label'],
            'value' => (int) round($aggregate === 'count(*)' ? $bucket['sum'] : ($bucket['weight'] ? $bucket['sum'] / $bucket['weight'] : 0)),
        ], array_slice($buckets, -($minutes / $bucket))));
    }
}
