(() => {
    const bulkForm = document.querySelector('[data-ipe-bulk]');
    const progress = document.querySelector('[data-ipe-progress]');
    const results = document.querySelector('[data-ipe-results]');
    let activeStatusChecks = 0;

    async function post(form, data) {
        const response = await fetch(form.action, {
            method: 'POST',
            headers: { Accept: 'application/json' },
            body: data,
        });
        const payload = await response.json().catch(() => null);

        if (!response.ok || !payload) {
            throw new Error(payload?.message || 'The request could not be completed. Check your history before trying again.');
        }

        return payload;
    }

    async function refreshHistory() {
        const history = document.querySelector('[data-ipe-history]');
        const response = await fetch(history.dataset.historyUrl, { cache: 'no-store' });

        if (!response.ok) {
            throw new Error();
        }

        const page = new DOMParser().parseFromString(await response.text(), 'text/html');
        const updatedHistory = page.querySelector('[data-ipe-history]');

        if (!updatedHistory) {
            throw new Error();
        }

        history.replaceWith(updatedHistory);
        window.history.replaceState(null, '', history.dataset.historyUrl);
    }

    bulkForm?.addEventListener('submit', async event => {
        event.preventDefault();
        const button = bulkForm.querySelector('button');
        const input = bulkForm.elements.tracking_ids;
        const entries = input.value.split(/[\s,;]+/).filter(Boolean);
        progress.hidden = false;
        results.replaceChildren();
        results.hidden = true;

        if (entries.length === 0 || entries.length > 50) {
            progress.textContent = 'Enter between 1 and 50 tracking IDs.';
            return;
        }

        if (entries.some(entry => !/^[A-Za-z0-9]{15}$/.test(entry))) {
            progress.textContent = 'Each tracking ID must contain exactly 15 letters or digits.';
            return;
        }

        if (activeStatusChecks > 0) {
            progress.textContent = 'Wait for the current status check to finish.';
            return;
        }

        const trackingIds = [...new Set(entries)];
        const failed = [];
        const statusButtons = document.querySelectorAll('[data-ipe-status] button');
        button.disabled = true;
        input.readOnly = true;
        statusButtons.forEach(statusButton => { statusButton.disabled = true; });
        results.hidden = false;

        try {
            const data = new FormData();
            data.set('_token', bulkForm.elements._token.value);

            for (const [index, trackingId] of trackingIds.entries()) {
                progress.textContent = `Submitting ${index + 1} of ${trackingIds.length}…`;
                data.set('tracking_id', trackingId);
                const item = document.createElement('li');
                try {
                    const response = await post(bulkForm, data);
                    item.textContent = `${trackingId} — ${response.message}`;
                } catch (error) {
                    failed.push(trackingId);
                    item.textContent = `${trackingId} — ${error.message}`;
                }
                results.append(item);
            }

            input.value = failed.join('\n');
            progress.textContent = `Processed ${trackingIds.length} tracking IDs. ${failed.length} need attention.`;

            if (failed.length < trackingIds.length) {
                await refreshHistory().catch(() => {
                    progress.textContent += ' Reload this page to update request history.';
                });
            }
        } finally {
            button.disabled = false;
            input.readOnly = false;
            statusButtons.forEach(statusButton => { statusButton.disabled = false; });
        }
    });

    document.addEventListener('submit', async event => {
        const form = event.target;
        if (!form.matches('[data-ipe-status]')) {
            return;
        }

        event.preventDefault();
        const record = form.closest('[data-ipe-record]');
        const message = record.querySelector('[data-ipe-status-message]');
        const button = form.querySelector('button');
        message.hidden = false;
        message.textContent = 'Checking status…';
        button.disabled = true;
        activeStatusChecks++;

        try {
            const result = await post(form, new FormData(form));
            const inProgress = result.status === 'New';
            record.querySelector('[data-ipe-status-text]').textContent = inProgress ? 'In Progress' : result.status;
            record.querySelector('[data-ipe-reply]').textContent = result.reply ?? '—';
            record.querySelector('[data-ipe-nin]').textContent = result.nin ?? '—';
            record.querySelector('[data-ipe-refunded]').hidden = !result.refunded;
            message.textContent = result.refunded ? 'Service charge refunded to your wallet.' : (inProgress ? 'In Progress' : 'Status checked.');
        } catch (error) {
            message.textContent = error.message;
        } finally {
            activeStatusChecks--;
            button.disabled = false;
        }
    });
})();
