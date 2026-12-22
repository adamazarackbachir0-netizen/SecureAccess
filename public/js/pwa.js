if ('serviceWorker' in navigator) {
    window.addEventListener('load', () => {
        const workerUrl = new URL('sw.js', document.baseURI);
        navigator.serviceWorker.register(workerUrl, { scope: new URL('.', workerUrl).pathname }).catch(() => {
            // PWA installability should not interrupt normal site use.
        });
    });
}
