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
 * Collects the monitoring entries of one request in memory and writes them in a single insert once the
 * response has been sent, so the monitoring never slows down the pages it measures.
 *
 * @author Hamza SRAIDI
 */
class MonitoringRecorder
{
    /** @var list<array<string, mixed>> */
    private array $pending = [];

    private ?MonitoringSetting $settings = null;

    /** Set while the recorder itself queries the database, so its own queries are never recorded. */
    private bool $busy = false;

    /**
     * Settings of the module, read once per request. Monitoring is off while its table does not exist yet.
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
     * End of a request: writes what was collected and forgets the settings, which may change before the next one.
     */
    public function terminate(): void
    {
        $this->flush();
        $this->settings = null;
    }

    /**
     * A page or API call that was served.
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
     * A SQL query, kept only when it is slower than the threshold of the settings.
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
     * An error reported by the application.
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
     * A sign-in event: success, failure or lockout after too many attempts.
     */
    public function authentication(MonitoringEntryType $type, ?string $email, ?int $userId, ?string $ip): void
    {
        $this->add($type, $email, ['user_id' => $userId, 'ip' => $ip]);
    }

    /**
     * Writes the entries collected during the request, and now and then deletes the expired ones.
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
            // The monitoring must never break the application: note the failure and move on.
            Log::warning('Monitoring entries could not be saved: '.$exception->getMessage());
        } finally {
            $this->busy = false;
        }
    }

    /**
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
