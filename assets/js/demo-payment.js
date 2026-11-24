(() => {
    const dialog = document.querySelector('#demo-payment-dialog');
    if (!dialog || typeof dialog.showModal !== 'function') {
        setupTicketFilters();
        return;
    }

    const form = dialog.querySelector('[data-demo-payment-form]');
    document.querySelectorAll('.open-demo-payment').forEach((button) => {
        button.addEventListener('click', () => {
            const title = dialog.querySelector('#demo-payment-title');
            if (title && button.dataset.paymentTitle) title.textContent = button.dataset.paymentTitle;

            const sourceForm = button.closest('.ticket-config-form');
            if (sourceForm) {
                ['bilhete_id', 'quantidade', 'extra_vip_id', 'codigo_promocional'].forEach((name) => {
                    const target = form.querySelector(`[name="${name}"]`);
                    const source = sourceForm.querySelector(`[name="${name}"]`);
                    if (target) target.value = source ? source.value : '';
                });
                const quantity = Number(sourceForm.querySelector('[name="quantidade"]')?.value || 1);
                const price = Number(sourceForm.querySelector('[name="quantidade"]')?.dataset.ticketPrice || 0);
                const extraSelect = sourceForm.querySelector('[name="extra_vip_id"]');
                const extraPrice = Number(extraSelect?.selectedOptions[0]?.dataset.price || 0);
                const total = document.querySelector('#demo-payment-amount');
                if (total) total.textContent = new Intl.NumberFormat('pt-PT', { style: 'currency', currency: 'EUR' }).format((price + extraPrice) * quantity);
            }
            dialog.showModal();
            dialog.querySelector('[name="pagamento_nome"]')?.focus();
        });
    });

    dialog.querySelector('[data-close-payment]')?.addEventListener('click', () => dialog.close());
    dialog.addEventListener('click', (event) => {
        if (event.target === dialog) dialog.close();
    });

    setupTicketFilters();

    function setupTicketFilters() {
        const categoryFilters = document.querySelectorAll('[data-ticket-filter]');
        categoryFilters.forEach((filter) => {
            filter.addEventListener('click', () => {
                const type = filter.dataset.ticketFilter;
                categoryFilters.forEach((button) => button.setAttribute('aria-pressed', String(button === filter)));
                document.querySelectorAll('.ticket-card[data-ticket-type]').forEach((card) => {
                    card.hidden = type !== 'todos' && card.dataset.ticketType !== type;
                });
                document.querySelectorAll('.race-ticket-block').forEach((block) => {
                    block.hidden = !block.querySelector('.ticket-card:not([hidden])');
                });
            });
        });
    }
})();
