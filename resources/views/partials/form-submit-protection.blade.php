<script>
    document.addEventListener('submit', function(e) {
        if (e.defaultPrevented) return;

        const form = e.target;
        if (!form || form.tagName !== 'FORM') return;
        if (form.hasAttribute('data-no-double-submit')) return;

        const method = (form.getAttribute('method') || 'GET').toUpperCase();
        if (method === 'GET') return;

        if (form.dataset.submitLocked === 'true') {
            e.preventDefault();
            return;
        }

        form.dataset.submitLocked = 'true';
        form.setAttribute('aria-busy', 'true');

        const buttons = form.querySelectorAll(
            'button:not([type]), button[type="submit"], input[type="submit"]'
        );

        buttons.forEach(btn => {
            if (btn.tagName === 'BUTTON') {
                btn.dataset.oldHtml = btn.innerHTML;
                btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin me-1"></i> Processing...';
            }

            btn.disabled = true;
        });
    });

    window.addEventListener('pageshow', function() {
        document.querySelectorAll('form[data-submit-locked="true"]').forEach(form => {
            form.dataset.submitLocked = 'false';
            form.removeAttribute('aria-busy');

            const buttons = form.querySelectorAll(
                'button:not([type]), button[type="submit"], input[type="submit"]'
            );

            buttons.forEach(btn => {
                btn.disabled = false;

                if (btn.dataset.oldHtml) {
                    btn.innerHTML = btn.dataset.oldHtml;
                    delete btn.dataset.oldHtml;
                }
            });
        });
    });
</script>
