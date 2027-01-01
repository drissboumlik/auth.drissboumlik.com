document.addEventListener('DOMContentLoaded', () => {
    const form = document.getElementById('env-form');
    if (!form) return;

    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content || '';
    const statusBanner = document.getElementById('env-status-banner');
    const saveButtons = form.querySelectorAll('[data-env-save-btn]');

    function showStatus(message, isError = false) {
        if (!statusBanner) return;

        statusBanner.textContent = message;
        statusBanner.classList.remove('hidden', 'border-(--danger)', 'text-(--danger)');
        if (isError) {
            statusBanner.classList.add('border-(--danger)', 'text-(--danger)');
        }
    }

    function setSaving(isSaving) {
        saveButtons.forEach((button) => {
            button.disabled = isSaving;
            const label = button.querySelector('span');
            if (label) {
                label.textContent = isSaving ? 'Saving...' : 'Save';
            }
        });
    }

    form.addEventListener('submit', async (event) => {
        event.preventDefault();
        if (!confirm('Are you sure ?')) return;

        const formData = new FormData(form);
        setSaving(true);

        try {
            const response = await fetch(form.action, {
                method: 'POST',
                headers: {
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                },
                body: formData,
            });

            const payload = await response.json().catch(() => ({}));

            if (!response.ok) {
                showStatus(payload.message || 'Unable to update environment variables.', true);
                return;
            }

            showStatus(payload.message || 'Env vars were set successfully!');
        } catch {
            showStatus('Something went wrong while saving environment variables.', true);
        } finally {
            setSaving(false);
        }
    });
});
