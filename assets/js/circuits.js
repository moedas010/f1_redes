(() => {
    const grid = document.querySelector('#circuits-grid');
    const search = document.querySelector('#circuit-search');
    const region = document.querySelector('#circuit-region');
    const sort = document.querySelector('#circuit-sort');
    const reset = document.querySelector('#circuit-reset');
    const count = document.querySelector('#circuit-result-count');
    const empty = document.querySelector('#circuit-no-results');

    if (!grid || !search || !region || !sort || !reset || !count || !empty) return;

    const cards = Array.from(grid.querySelectorAll('[data-circuit-card]'));
    const normalise = value => value.normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLocaleLowerCase('pt-PT');

    function update() {
        const term = normalise(search.value.trim());
        let shown = 0;
        for (const card of cards) {
            const matchesTerm = normalise(card.dataset.name || '').includes(term);
            const matchesRegion = !region.value || card.dataset.region === region.value;
            card.hidden = !(matchesTerm && matchesRegion);
            if (!card.hidden) shown++;
        }
        count.textContent = `A mostrar ${shown} de ${cards.length} circuitos`;
        empty.hidden = shown !== 0;
    }

    function reorder() {
        const mode = sort.value;
        const compare = {
            calendar: (a, b) => Number(b.dataset.current) - Number(a.dataset.current) || Number(a.dataset.order) - Number(b.dataset.order),
            name: (a, b) => (a.querySelector('h3')?.textContent || '').localeCompare(b.querySelector('h3')?.textContent || '', 'pt'),
            'length-asc': (a, b) => Number(a.dataset.length) - Number(b.dataset.length),
            'length-desc': (a, b) => Number(b.dataset.length) - Number(a.dataset.length),
            'laps-desc': (a, b) => Number(b.dataset.laps) - Number(a.dataset.laps),
        }[mode];
        cards.sort(compare).forEach(card => grid.appendChild(card));
        update();
    }

    search.addEventListener('input', update);
    region.addEventListener('change', update);
    sort.addEventListener('change', reorder);
    reset.addEventListener('click', () => {
        search.value = '';
        region.value = '';
        sort.value = 'calendar';
        reorder();
        search.focus();
    });
    document.addEventListener('keydown', event => {
        if (event.key === '/' && !event.ctrlKey && !event.metaKey && !['INPUT', 'TEXTAREA', 'SELECT'].includes(document.activeElement?.tagName)) {
            event.preventDefault();
            search.focus();
        }
    });
})();
