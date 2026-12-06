document.querySelectorAll('[data-loprecord-request]').forEach((form) => {
    form.addEventListener('submit', async (event) => {
        event.preventDefault();

        const button = form.querySelector('button[type="submit"]');
        if (button.disabled) {
            return;
        }

        const error = form.closest('[data-loprecord-scope], .card-body').querySelector('[data-loprecord-error]')
            ?? document.querySelector('#message');
        const errorBox = error.closest('[role="alert"]') ?? error;
        const result = document.getElementById('validation-info');
        const downloads = document.getElementById('download');
        const originalText = button.textContent.trim();

        button.disabled = true;
        button.textContent = 'Processing…';
        errorBox.hidden = true;
        downloads?.classList.add('d-none');

        if (result) {
            result.replaceChildren();
        }

        try {
            const response = await fetch(form.action, {
                method: 'POST',
                headers: { Accept: 'application/json' },
                body: new FormData(form),
                cache: 'no-store',
            });
            const payload = await response.json();

            if (!response.ok) {
                const validationMessage = Object.values(payload.errors ?? {}).flat()[0];
                const message = validationMessage ?? payload.message ?? 'The request could not be completed.';
                const reference = payload.transID ? ` Reference: ${payload.transID}.` : '';
                throw new Error(message + reference);
            }

            if (payload.reload) {
                window.location.reload();
                return;
            }

            if (result && typeof payload.view === 'string') {
                result.innerHTML = payload.view;
                result.classList.remove('hidden');
                downloads?.classList.remove('d-none');
            }
        } catch (exception) {
            error.textContent = exception instanceof SyntaxError
                ? 'The request could not be completed. Please try again.'
                : exception.message;
            errorBox.hidden = false;
            errorBox.style.display = '';
        } finally {
            button.disabled = false;
            button.textContent = originalText;
        }
    });
});

document.addEventListener('click', async (event) => {
    const button = event.target.closest('button[data-slip-url]');
    if (!button || button.disabled) {
        return;
    }

    const message = button.closest('[data-verification-slips]').querySelector('[data-slip-message]');
    const opensWindow = button.dataset.slipFormat === 'html';
    const popup = opensWindow ? window.open('', '_blank') : null;
    message.hidden = false;

    if (opensWindow && !popup) {
        message.textContent = 'Allow pop-ups to open this slip.';
        return;
    }

    if (popup) {
        popup.opener = null;
    }

    button.disabled = true;
    message.textContent = 'Preparing slip…';

    try {
        const response = await fetch(button.dataset.slipUrl, { cache: 'no-store' });
        const contentType = response.headers.get('Content-Type') ?? '';
        if (!response.ok || contentType.includes('application/json')) {
            const payload = await response.json();
            if (!response.ok || !popup || typeof payload.view !== 'string') {
                const firstError = Object.values(payload.errors ?? {}).flat()[0];
                throw new Error(firstError ?? payload.message ?? 'The slip could not be downloaded.');
            }

            popup.document.open();
            popup.document.write(payload.view);
            popup.document.close();
        } else if (!opensWindow && contentType.includes('application/pdf')) {
            const disposition = response.headers.get('Content-Disposition') ?? '';
            const filename = disposition.match(/filename="?([^";]+)"?/i)?.[1] ?? 'verification-slip.pdf';
            const url = URL.createObjectURL(await response.blob());
            const link = document.createElement('a');
            link.href = url;
            link.download = filename;
            document.body.append(link);
            link.click();
            link.remove();
            setTimeout(() => URL.revokeObjectURL(url), 1000);
        } else {
            throw new Error('The slip could not be downloaded.');
        }

        message.hidden = true;
    } catch (error) {
        popup?.close();
        message.textContent = error instanceof SyntaxError ? 'The slip could not be downloaded.' : error.message;
    } finally {
        button.disabled = false;
    }
});
