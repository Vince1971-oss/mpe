(function () {
    if (!('serviceWorker' in navigator)) return;

    var script = document.currentScript;
    if (!script || !script.src) return;

    var serviceWorkerUrl = new URL('../../service-worker.js', script.src);
    navigator.serviceWorker.register(serviceWorkerUrl)
        .catch(function (error) {
            console.error('Échec de l’enregistrement du service worker MPE.', error);
        });
})();
