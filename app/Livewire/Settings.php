<?php

namespace App\Livewire;

use App\Jobs\SyncPlexLibrary;
use App\Models\Companion;
use App\Models\Movie;
use App\Models\PlexAccount;
use App\Models\StreamingSubscription;
use App\Services\Plex\PlexClient;
use App\Services\Tmdb\TmdbClient;
use App\Services\Tmdb\TmdbException;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * Einstellungen: Begleitungen anlegen, bearbeiten, sortieren (Drag & Drop) und löschen.
 */
#[Title('Einstellungen')]
class Settings extends Component
{
    public string $name = '';

    public string $maxFsk = '';

    /**
     * So viele der in Deutschland wichtigsten Anbieter stehen zur Auswahl.
     */
    private const int OFFERED_PROVIDERS = 24;

    /**
     * So lange (Sekunden) wartet die Seite auf das Ende des Plex-Abgleichs; er selbst läuft danach weiter.
     */
    private const int PLEX_SYNC_WAIT_SECONDS = 120;

    /**
     * Unix-Zeit, zu der hier ein Plex-Abgleich angestoßen wurde; null = es läuft keiner.
     */
    #[Locked]
    public ?int $plexSyncStartedAt = null;

    public ?string $plexSyncMessage = null;

    public ?int $editingId = null;

    public string $editName = '';

    public string $editMaxFsk = '';

    /**
     * @return Collection<int, Companion>
     */
    #[Computed]
    public function companions(): Collection
    {
        return Companion::query()->ordered()->withCount('viewings')->get();
    }

    public function addCompanion(): void
    {
        $validated = $this->validate([
            'name' => ['required', 'string', 'max:50', Rule::unique('companions', 'name')],
            'maxFsk' => ['nullable', Rule::in(Companion::FSK_LEVELS)],
        ], attributes: ['name' => 'Name', 'maxFsk' => 'max. FSK']);

        Companion::create([
            'name' => trim($validated['name']),
            'max_fsk' => $this->toFsk($validated['maxFsk']),
            'sort' => (int) Companion::query()->max('sort') + 1,
        ]);

        $this->reset('name', 'maxFsk');
        unset($this->companions);
        $this->dispatch('notify', message: 'Begleitung hinzugefügt.');
    }

    public function startEditing(int $companionId): void
    {
        $companion = Companion::findOrFail($companionId);

        $this->resetErrorBag();
        $this->editingId = $companion->id;
        $this->editName = $companion->name;
        $this->editMaxFsk = (string) $companion->max_fsk;
    }

    public function saveCompanion(): void
    {
        $companion = Companion::findOrFail($this->editingId);

        $validated = $this->validate([
            'editName' => ['required', 'string', 'max:50', Rule::unique('companions', 'name')->ignore($companion->id)],
            'editMaxFsk' => ['nullable', Rule::in(Companion::FSK_LEVELS)],
        ], attributes: ['editName' => 'Name', 'editMaxFsk' => 'max. FSK']);

        $companion->update([
            'name' => trim($validated['editName']),
            'max_fsk' => $this->toFsk($validated['editMaxFsk']),
        ]);

        $this->cancelEditing();
        unset($this->companions);
        $this->dispatch('notify', message: 'Begleitung gespeichert.');
    }

    public function cancelEditing(): void
    {
        $this->reset('editingId', 'editName', 'editMaxFsk');
        $this->resetErrorBag();
    }

    public function deleteCompanion(int $companionId): void
    {
        Companion::findOrFail($companionId)->delete();

        if ($this->editingId === $companionId) {
            $this->cancelEditing();
        }

        unset($this->companions);
        $this->dispatch('notify', message: 'Begleitung gelöscht.');
    }

    /**
     * Handler für wire:sort: verschiebt eine Begleitung an die neue (nullbasierte) Position.
     */
    public function moveCompanion(int|string $companionId, int $position): void
    {
        $ids = Companion::query()->ordered()->pluck('id')->map(fn ($id): int => (int) $id)->all();
        $companionId = (int) $companionId;

        if (! in_array($companionId, $ids, true)) {
            return;
        }

        $ids = array_values(array_diff($ids, [$companionId]));
        array_splice($ids, max(0, min($position, count($ids))), 0, [$companionId]);

        DB::transaction(function () use ($ids): void {
            foreach ($ids as $index => $id) {
                Companion::whereKey($id)->update(['sort' => $index + 1]);
            }
        });

        unset($this->companions);
    }

    /**
     * Anbieter zur Auswahl: deine Abos zuerst, dann die in Deutschland wichtigsten.
     *
     * @return array{providers: list<array{id: int, name: string, logo_path: ?string}>, error: ?string}
     */
    #[Computed]
    public function streamingProviders(): array
    {
        $subscriptions = StreamingSubscription::query()->orderBy('name')->get()
            ->map(fn (StreamingSubscription $subscription): array => ['id' => $subscription->provider_id, 'name' => $subscription->name, 'logo_path' => $subscription->logo_path]);

        try {
            $popular = collect(app(TmdbClient::class)->watchProviders())->take(self::OFFERED_PROVIDERS);
            $error = null;
        } catch (TmdbException $exception) {
            report($exception);
            $popular = collect();
            $error = 'Die Anbieterliste von TMDB ist gerade nicht erreichbar.';
        }

        return ['providers' => $subscriptions->concat($popular)->unique('id')->values()->all(), 'error' => $error];
    }

    public function toggleSubscription(int $providerId): void
    {
        $subscription = StreamingSubscription::find($providerId);

        if ($subscription !== null) {
            $subscription->delete();
        } else {
            $provider = collect(app(TmdbClient::class)->watchProviders())->firstWhere('id', $providerId);

            if ($provider !== null) {
                StreamingSubscription::create(['provider_id' => $provider['id'], 'name' => $provider['name'], 'logo_path' => $provider['logo_path']]);
            }
        }

        unset($this->streamingProviders);
    }

    /**
     * Plex-Bibliothek sofort abgleichen statt erst in der Nacht.
     */
    public function syncPlex(PlexClient $plex): void
    {
        if ($plex->isConfigured()) {
            $this->plexSyncStartedAt = now()->getTimestamp();
            $this->plexSyncMessage = null;
            SyncPlexLibrary::dispatch();
        }
    }

    /**
     * Läuft per wire:poll, solange der Abgleich nicht fertig ist.
     */
    public function checkPlexSync(): void
    {
        if ($this->plexSyncStartedAt === null) {
            return;
        }

        $lastSync = Cache::get(SyncPlexLibrary::LAST_SYNC_CACHE_KEY);

        if ($lastSync !== null && Carbon::parse($lastSync['at'])->getTimestamp() >= $this->plexSyncStartedAt) {
            $this->plexSyncStartedAt = null;
            $this->dispatch('notify', message: 'Plex abgeglichen.');
        } elseif (now()->getTimestamp() - $this->plexSyncStartedAt >= self::PLEX_SYNC_WAIT_SECONDS) {
            $this->plexSyncStartedAt = null;
            $this->plexSyncMessage = 'Der Abgleich ist noch nicht fertig. Vielleicht ist Plex gerade nicht erreichbar; Filmlog versucht es im Hintergrund weiter.';
        }
    }

    /**
     * Legt fest, ob Scrobbles dieses Plex-Kontos als Sichtung zählen.
     */
    public function togglePlexAccount(int $plexAccountId): void
    {
        $account = PlexAccount::findOrFail($plexAccountId);
        $account->update(['counts_viewings' => ! $account->counts_viewings]);
    }

    public function render(PlexClient $plex): View
    {
        $webhookSecret = (string) config('services.plex.webhook_secret');

        return view('livewire.settings', [
            'fskLevels' => Companion::FSK_LEVELS,
            'plexIsConfigured' => $plex->isConfigured(),
            'plexWebhookUrl' => $webhookSecret !== '' ? route('webhooks.plex', $webhookSecret) : null,
            'plexLastSync' => Cache::get(SyncPlexLibrary::LAST_SYNC_CACHE_KEY),
            'plexMovies' => Movie::query()->where('on_plex', true)->count(),
            'subscribedProviderIds' => StreamingSubscription::providerIds(),
            'plexAccounts' => PlexAccount::query()->orderByDesc('counts_viewings')->orderBy('title')->get(),
        ]);
    }

    private function toFsk(?string $value): ?int
    {
        return $value === null || $value === '' ? null : (int) $value;
    }
}
