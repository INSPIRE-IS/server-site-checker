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

            if (!response.ok) return;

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
