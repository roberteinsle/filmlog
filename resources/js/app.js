import { Passkeys, PasskeyExistsError, UnexpectedResponseError, UserCancelledError } from '@laravel/passkeys';

/**
 * Passkey-Login und -Verwaltung laufen über Alpine (x-data) in den Blade-Views.
 */
window.Passkeys = Passkeys;
window.PasskeyErrors = {
    PasskeyExistsError,
    UnexpectedResponseError,
    UserCancelledError,

    /**
     * Kurzer Grund für die Fehlermeldung, z. B. „ (HTTP 422: Invalid credential format.)“.
     */
    describe(error) {
        const reason = [error?.status ? `HTTP ${error.status}` : null, error?.message].filter(Boolean).join(': ');

        return reason ? ` (${reason})` : '';
    },
};

/**
 * Bilder von TMDB blenden weich ein, sobald sie geladen sind. Ohne gesetzte Attribute oder Klassen, damit
 * Livewire beim Aktualisieren nichts zurücksetzt und Bilder ohne JavaScript sichtbar bleiben.
 */
document.addEventListener(
    'load',
    ({ target }) => {
        if (target instanceof HTMLImageElement && target.loading === 'lazy' && !matchMedia('(prefers-reduced-motion: reduce)').matches) {
            target.animate([{ opacity: 0 }, { opacity: 1 }], { duration: 250, easing: 'ease-out' });
        }
    },
    true,
);

/**
 * Kommt eine Aktion nicht beim Server an (kein Netz) oder scheitert sie dort (5xx, z. B. während eines Updates),
 * sagt das eine Meldung. Regelmäßiges Nachladen per wire:poll bleibt still. Lokal zeigt Livewire weiter die Fehlerseite.
 */
document.addEventListener('livewire:init', () => {
    window.Livewire.interceptMessage(({ message, onSuccess, onFailure, onError }) => {
        const isPoll = () => [...message.actions].every((action) => action.metadata.type === 'poll');
        const notify = (text) => {
            if (!isPoll()) {
                window.dispatchEvent(new CustomEvent('notify', { detail: { message: text, isError: true } }));
            }
        };

        // Klappt der nächste Versuch, darf die alte Fehlermeldung nicht stehen bleiben.
        onSuccess(() => {
            if (!isPoll()) {
                window.dispatchEvent(new CustomEvent('connection-restored'));
            }
        });
        onFailure(() => notify('Keine Verbindung zu Filmlog. Bitte versuch es noch einmal.'));
        onError(({ response, preventDefault }) => {
            if (response.status >= 500 && import.meta.env.PROD) {
                preventDefault();
                notify('Das hat nicht geklappt. Bitte versuch es gleich noch einmal.');
            }
        });
    });
});
