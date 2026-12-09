<?php

namespace App\Services;

use App\Enums\MonitoringEntryType;
use App\Models\MonitoringEntry;
use App\Models\MonitoringSetting;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Lottery;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

/**
 * Enregistreur du module de monitoring.
 *
 * Il garde en mémoire les événements d'une requête (page servie, requête SQL lente, erreur, connexion)
 * et les écrit en une seule insertion une fois la réponse envoyée : le monitoring ne ralentit jamais
 * les pages qu'il mesure. Rien n'est enregistré quand le module ou la section concernée est coupé.
 * Une instance par requête (enregistrée en « scoped » dans AppServiceProvider).
 *
 * @author Hamza SRAIDI
 */
class MonitoringRecorder
{
    /**
     * Événements en attente d'écriture.
     *
     * @var list<array<string, mixed>>
     */
    private array $pending = [];

    private ?MonitoringSetting $settings = null;

    /** Vrai pendant que l'enregistreur interroge lui-même la base, pour ne jamais enregistrer ses propres requêtes. */
    private bool $busy = false;

    /**
     * Réglages du module, lus une fois par requête. Le monitoring reste coupé tant que sa table n'existe pas
     * (par exemple avant les migrations).
     */
    public function settings(): MonitoringSetting
    {
        if ($this->settings !== null) {
            return $this->settings;
        }

        $this->busy = true;
        try {
            return $this->settings = MonitoringSetting::current();
        } catch (Throwable) {
            return new MonitoringSetting([...MonitoringSetting::defaults(), 'enabled' => false]);
        } finally {
            $this->busy = false;
        }
    }

    /**
     * Fin de requête : écrit ce qui a été collecté et oublie les réglages, qui peuvent changer d'ici la suivante.
     */
    public function terminate(): void
    {
        $this->flush();
        $this->settings = null;
    }

    /**
     * Une page ou un appel API servi, avec son code HTTP et sa durée.
     */
    public function request(Request $request, Response $response, int $durationMs): void
    {
        $route = $request->route();
        $path = $route?->uri() ?? $request->path();

        $this->add(MonitoringEntryType::Request, $request->method().' /'.ltrim($path, '/'), [
            'status' => $response->getStatusCode(),
            'duration_ms' => $durationMs,
            'ip' => $request->ip(),
            'user_id' => $request->user()?->id,
        ]);
    }

    /**
     * Une requête SQL, gardée seulement si elle est plus lente que le seuil choisi dans les réglages.
     */
    public function query(QueryExecuted $query): void
    {
        if ($this->busy || $query->time < $this->settings()->slow_query_ms) {
            return;
        }

        $this->add(MonitoringEntryType::SlowQuery, Str::limit($query->sql, 480), [
            'duration_ms' => (int) round($query->time),
        ]);
    }

    /**
     * Une erreur signalée par l'application (classe, message, fichier et ligne).
     */
    public function exception(Throwable $exception): void
    {
        $request = app()->runningInConsole() ? null : request();

        $this->add(MonitoringEntryType::Exception, $exception::class, [
            'ip' => $request?->ip(),
            'user_id' => Auth::id(),
            'details' => [
                'message' => Str::limit($exception->getMessage(), 500),
                'url' => $request ? $request->method().' '.$request->path() : 'console',
                'file' => Str::after($exception->getFile(), base_path().DIRECTORY_SEPARATOR).':'.$exception->getLine(),
            ],
        ]);
    }

    /**
     * Un événement de connexion : réussite, échec, ou blocage après trop d'essais.
     */
    public function authentication(MonitoringEntryType $type, ?string $email, ?int $userId, ?string $ip): void
    {
        $this->add($type, $email, ['user_id' => $userId, 'ip' => $ip]);
    }

    /**
     * Écrit les événements collectés pendant la requête, et de temps en temps (1 fois sur 200)
     * supprime ceux qui ont dépassé la durée de conservation.
     */
    public function flush(): void
    {
        if ($this->pending === [] || $this->busy) {
            return;
        }

        $entries = $this->pending;
        $this->pending = [];
        $this->busy = true;

        try {
            MonitoringEntry::query()->insert($entries);

            Lottery::odds(1, 200)->winner(fn () => MonitoringEntry::query()
                ->where('created_at', '<', now()->subDays($this->settings()->retention_days))
                ->delete())->choose();
        } catch (Throwable $exception) {
            // Le monitoring ne doit jamais casser l'application : on note l'échec dans le journal et on continue.
            Log::warning('Monitoring entries could not be saved: '.$exception->getMessage());
        } finally {
            $this->busy = false;
        }
    }

    /**
     * Ajoute un événement à la liste d'attente, si sa section est enregistrée.
     *
     * @param  array<string, mixed>  $values
     */
    private function add(MonitoringEntryType $type, ?string $label, array $values = []): void
    {
        if (! $this->settings()->records($type->section())) {
            return;
        }

        $this->pending[] = [
            'type' => $type->value,
            'label' => $label === null ? null : Str::limit($label, 495),
            'user_id' => $values['user_id'] ?? null,
            'status' => $values['status'] ?? null,
            'duration_ms' => $values['duration_ms'] ?? null,
            'ip' => $values['ip'] ?? null,
            'details' => isset($values['details']) ? json_encode($values['details'], JSON_UNESCAPED_UNICODE) : null,
            'created_at' => now(),
        ];
    }
}
