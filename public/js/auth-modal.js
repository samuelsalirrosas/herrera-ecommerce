// Login/registro con Google vía ventana emergente (Google no permite iframes/modales embebidos).
// El popup hace todo el intercambio con Google y al terminar le avisa a esta ventana por postMessage.

let googleAuthPopup = null;
let googleAuthPollInterval = null;
// Se pone en true apenas llega CUALQUIER postMessage válido del popup (éxito o error) --
// si el popup se cierra sin que esto haya pasado, fue el usuario cerrando el selector de
// cuenta de Google sin elegir ninguna.
let googleAuthResolved = false;

window.openGooglePopup = function () {
    googleAuthResolved = false;

    const width = 500;
    const height = 620;
    const left = window.screenX + (window.outerWidth - width) / 2;
    const top = window.screenY + (window.outerHeight - height) / 2;

    googleAuthPopup = window.open(
        '/auth/google/redirect',
        'google-oauth',
        `width=${width},height=${height},left=${left},top=${top}`
    );

    if (googleAuthPollInterval) {
        clearInterval(googleAuthPollInterval);
    }

    googleAuthPollInterval = setInterval(function () {
        if (googleAuthPopup && googleAuthPopup.closed) {
            clearInterval(googleAuthPollInterval);
            googleAuthPollInterval = null;

            // El popup se cerró sin que llegara ningún postMessage -- el usuario cerró el
            // selector de cuenta de Google sin elegir ninguna. Reusamos el mismo mecanismo
            // de alerta que un error real de Google (google-login-error / $errorMessage).
            if (!googleAuthResolved) {
                Livewire.dispatch('google-login-error');
            }
        }
    }, 500);
};

window.addEventListener('message', function (event) {
    if (event.origin !== window.location.origin) {
        return;
    }

    if (!event.data || typeof event.data.type !== 'string') {
        return;
    }

    if (event.data.type === 'google-auth-success') {
        googleAuthResolved = true;
        Livewire.dispatch('google-login-success');
    } else if (event.data.type === 'google-auth-error') {
        googleAuthResolved = true;
        Livewire.dispatch('google-login-error');
    }
});
