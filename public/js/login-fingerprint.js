document.addEventListener('DOMContentLoaded', () => {
    const form = document.querySelector('form[data-fingerprint-url]');
    if (!form) {
        return;
    }

    const submitButton = form.querySelector('button[type="submit"]');
    let submitting = false;

    form.addEventListener('submit', async (event) => {
        if (submitting) {
            return;
        }

        event.preventDefault();
        submitting = true;
        submitButton.disabled = true;
        const fingerprint = {
            screen_width: window.screen?.width ?? null,
            screen_height: window.screen?.height ?? null,
            timezone: Intl.DateTimeFormat().resolvedOptions().timeZone || null,
            hardware_concurrency: navigator.hardwareConcurrency ?? null,
            battery_level: null,
        };

        if (typeof navigator.getBattery === 'function') {
            try {
                const battery = await navigator.getBattery();
                fingerprint.battery_level = battery.level;
            } catch {
                fingerprint.battery_level = null;
            }
        }

        try {
            const response = await fetch(form.dataset.fingerprintUrl, {
                method: 'POST',
                credentials: 'same-origin',
                headers: {
                    'Accept': 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': form.querySelector('input[name="_token"]').value,
                },
                body: JSON.stringify(fingerprint),
            });

            if (!response.ok) {
                throw new Error('Échec de l’enregistrement des données techniques.');
            }
        } catch {
            const notice = document.createElement('p');
            notice.className = 'notice notice-error';
            notice.setAttribute('role', 'status');
            notice.textContent = 'Les données techniques de l’appareil n’ont pas pu être enregistrées. La connexion va continuer.';
            form.prepend(notice);
        }

        HTMLFormElement.prototype.submit.call(form);
    });
});
