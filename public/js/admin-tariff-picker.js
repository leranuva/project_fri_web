document.querySelectorAll('[data-tariff-picker]').forEach((picker) => {
    const input = picker.querySelector('#tariff_search');
    const results = picker.querySelector('[data-tariff-results]');
    const status = picker.querySelector('[data-tariff-status]');
    const selectedCode = picker.querySelector('[data-tariff-code]');
    const selection = picker.querySelector('[data-tariff-selection]');
    const selectedText = picker.querySelector('[data-tariff-selected-text]');
    const nandina = picker.querySelector('#arancel_code');
    const national = picker.querySelector('#arancel_subpartida');
    let timer;
    let pending;

    function displayCode(code) {
        return code.length === 4 ? code.slice(0, 2) + '.' + code.slice(2) :
            code.slice(0, 4) + '.' + code.slice(4).match(/.{2}/g).join('.');
    }

    function select(entry) {
        selectedCode.value = entry.code;
        nandina.value = displayCode(entry.code.slice(0, 8));
        national.value = displayCode(entry.code);
        nandina.readOnly = true;
        national.readOnly = true;
        selectedText.textContent = 'Partida ' + displayCode(entry.code.slice(0, 4)) +
            ' · ' + national.value + ' · ' + entry.description;
        selection.hidden = false;
        results.replaceChildren();
        status.textContent = 'Subpartida seleccionada.';
        input.focus();
    }

    function render(entries) {
        results.replaceChildren();
        status.textContent = entries.length
            ? entries.length + (entries.length === 30 ? ' resultados. Afina la búsqueda si hace falta.' : ' resultados.')
            : 'No encontré coincidencias en este catálogo.';

        for (const entry of entries) {
            const item = document.createElement('li');
            const button = document.createElement('button');
            button.type = 'button';
            button.className = 'block w-full rounded-lg border border-white/20 p-3 text-left text-white hover:bg-white/10';
            const title = document.createElement('span');
            title.className = 'block font-semibold';
            const level = {4: 'Partida', 6: 'Subpartida SA', 8: 'Subpartida NANDINA', 10: 'Subpartida nacional'}[entry.code.length];
            title.textContent = displayCode(entry.code) + ' · ' + level + ' · ' + entry.description;
            button.append(title);

            const details = [entry.context, entry.unit && 'Unidad: ' + entry.unit, entry.duty && 'Arancel de referencia: ' + entry.duty,
                entry.notes, entry.source + ', pág. ' + entry.page].filter(Boolean);
            const metadata = document.createElement('span');
            metadata.className = 'block mt-1 text-xs text-white/70';
            metadata.textContent = details.join(' · ');
            button.append(metadata);

            if (entry.code.length < 10) {
                const hint = document.createElement('span');
                hint.className = 'block mt-1 text-sm underline';
                hint.textContent = 'Ver subpartidas de este código';
                button.append(hint);
            }
            button.addEventListener('click', () => {
                if (entry.code.length === 10) {
                    select(entry);
                } else {
                    input.value = displayCode(entry.code);
                    input.focus();
                    search(entry.code, true);
                }
            });
            item.append(button);
            results.append(item);
        }
    }

    async function search(term, descendants = false) {
        const controller = new AbortController();
        pending?.abort();
        pending = controller;
        const url = new URL(picker.dataset.tariffPicker);
        url.searchParams.set('q', term);
        if (descendants) url.searchParams.set('children', '1');
        status.textContent = 'Buscando…';
        try {
            const response = await fetch(url, {headers: {Accept: 'application/json'}, signal: controller.signal});
            if (!response.ok) throw new Error('Search failed');
            const entries = await response.json();
            if (pending === controller) render(entries);
        } catch (error) {
            if (error.name !== 'AbortError' && pending === controller) {
                status.textContent = 'No se pudo consultar el catálogo. Vuelve a intentar.';
            }
        }
    }

    input.addEventListener('input', () => {
        clearTimeout(timer);
        pending?.abort();
        pending = null;
        results.replaceChildren();
        status.textContent = '';
        const term = input.value.trim();
        if (term.length >= 2) timer = setTimeout(() => search(term), 250);
    });
    input.addEventListener('keydown', (event) => {
        if (event.key !== 'Enter') return;
        event.preventDefault();
        const firstResult = results.querySelector('button');
        if (firstResult) firstResult.focus();
    });
    picker.querySelector('[data-tariff-clear]').addEventListener('click', () => {
        selectedCode.value = '';
        nandina.readOnly = false;
        national.readOnly = false;
        selection.hidden = true;
        nandina.focus();
    });
});
