const runDialog = document.querySelector('[data-run-dialog]');

document.querySelector('[data-open-run-dialog]')?.addEventListener('click', () => runDialog?.showModal());
document.querySelector('[data-close-run-dialog]')?.addEventListener('click', () => runDialog?.close());

const progress = document.querySelector('[data-run-progress]');

if (progress) {
    const statusUrl = progress.dataset.statusUrl;

    const poll = async () => {
        try {
            const response = await fetch(statusUrl, {
                headers: { Accept: 'application/json' },
                credentials: 'same-origin',
            });

            if (!response.ok) throw new Error('Progress is temporarily unavailable');

            const run = await response.json();
            const count = progress.querySelector('[data-progress-count]');
            const percent = progress.querySelector('[data-progress-percent]');
            const bar = progress.querySelector('[data-progress-bar]');
            const meter = bar?.parentElement;

            if (count) count.textContent = `${run.completed_checks} of ${run.total_checks || 'pending'} checks`;
            if (percent) percent.textContent = `${run.progress}%`;
            if (bar) bar.style.width = `${run.progress}%`;
            meter?.setAttribute('aria-valuenow', String(run.progress));

            if (run.finished) {
                window.location.assign(run.dashboard_url);
                return;
            }

            window.setTimeout(poll, 2000);
        } catch {
            window.setTimeout(poll, 5000);
        }
    };

    window.setTimeout(poll, 1500);
}

const diagnostics = document.querySelector('[data-checker-diagnostics]');

diagnostics?.addEventListener('submit', async (event) => {
    event.preventDefault();
    const button = diagnostics.querySelector('button');
    const ssh = diagnostics.querySelector('[data-diagnostic-ssh]');
    const queue = diagnostics.querySelector('[data-diagnostic-queue]');
    const request = async (url, options = {}) => {
        const response = await fetch(url, {
            ...options,
            headers: { Accept: 'application/json' },
            signal: AbortSignal.timeout(45000),
        });
        if (!response.ok) throw new Error(String(response.status));
        return response.json();
    };

    button.disabled = true;
    ssh.textContent = 'SSH — Testing the server account…';
    queue.textContent = 'Queue — Submitting a test job…';

    try {
        const result = await request(diagnostics.action, {
            method: 'POST',
            body: new FormData(diagnostics),
        });
        ssh.textContent = `SSH — ${result.ssh}`;
        if (result.queue.message) {
            queue.textContent = `Queue — ${result.queue.message}`;
            return;
        }

        queue.textContent = 'Queue — Waiting for a worker on site-checker…';
        const deadline = Date.now() + 20000;
        do {
            const status = await request(result.queue.status_url);
            if (status.state === 'processed') {
                queue.textContent = 'Queue — A worker on site-checker processed the test job.';
                return;
            }
            await new Promise(resolve => window.setTimeout(resolve, 1500));
        } while (Date.now() < deadline);

        queue.textContent = 'Queue — No response yet. The worker may be busy. If refreshes stay queued, check the worker on the checker host. It should listen to site-checker and use this app’s queue and cache settings.';
    } catch (error) {
        if (error.message === '429') {
            ssh.textContent = 'Too many tests. Try again in a minute.';
            queue.textContent = '';
        } else if (error.message === '401' || error.message === '419') {
            ssh.textContent = 'Your session expired. Reload the dashboard before testing again.';
            queue.textContent = '';
        } else if (ssh.textContent.includes('Testing')) {
            ssh.textContent = 'The dashboard did not receive a diagnostic result. Reload and try again.';
            queue.textContent = '';
        } else {
            queue.textContent = 'Queue — The dashboard could not read the worker test status.';
        }
    } finally {
        button.disabled = false;
    }
});
