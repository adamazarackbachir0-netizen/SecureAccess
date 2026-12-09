// Demande une confirmation avant d'envoyer un formulaire marqué data-confirm.
// Remplace les attributs onsubmit="..." en ligne, bloqués par la Content-Security-Policy.
document.addEventListener('submit', function (event) {
    var form = event.target;
    if (form instanceof HTMLFormElement && form.dataset.confirm && !window.confirm(form.dataset.confirm)) {
        event.preventDefault();
    }
});
