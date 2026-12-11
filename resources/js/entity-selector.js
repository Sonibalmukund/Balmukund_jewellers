import { Modal } from 'bootstrap';

document.querySelectorAll('[data-entity-selector]').forEach((selector) => {
    const key = selector.dataset.entityKey;
    const idInput = selector.querySelector('[data-entity-id]');
    const selected = selector.querySelector('[data-entity-selected]');
    const lookup = selector.querySelector('[data-entity-lookup]');
    const search = selector.querySelector('[data-entity-search]');
    const results = selector.querySelector('[data-entity-results]');
    const errorBox = selector.querySelector('[data-entity-error]');
    const modalElement = document.querySelector(selector.dataset.modal);
    document.body.append(modalElement);
    const modal = Modal.getOrCreateInstance(modalElement);
    const inlineForm = modalElement.querySelector('[data-entity-inline-form]');
    const inlineErrors = modalElement.querySelector('[data-inline-errors]');
    const inlinePrompt = modalElement.querySelector('[data-inline-prompt]');
    let timer;
    let request;
    let lastOpened = '';

    const detailFor = (entity) => entity.mobile || entity.speciality || entity.gst_number || 'No contact added';
    const selectEntity = (entity) => {
        if (selector.dataset.redirectTemplate) {
            window.location.href = selector.dataset.redirectTemplate.replace('__ID__', entity.id);
            return;
        }
        idInput.value = entity.id;
        selector.querySelector('[data-entity-selected-name]').textContent = entity.name;
        selector.querySelector('[data-entity-selected-detail]').textContent = detailFor(entity);
        selected.classList.remove('d-none');
        lookup.classList.add('d-none');
        results.hidden = true;
        search.value = '';
        errorBox.classList.add('d-none');
        selector.dispatchEvent(new CustomEvent('entity:selected', { bubbles: true, detail: { entity } }));
    };

    const openCreate = (term = '', automatic = false) => {
        inlineForm.querySelectorAll('input, textarea').forEach((field) => { field.value = ''; });
        inlineErrors.classList.add('d-none');
        inlinePrompt.textContent = automatic ? `No ${key} found for “${term}”. Complete the details to create it.` : '';
        inlinePrompt.classList.toggle('d-none', !automatic);
        const digits = term.replace(/\D/g, '');
        let target = inlineForm.querySelector('[data-inline-name]');
        if (key === 'customer' && /[\u0A80-\u0AFF]/.test(term)) target = inlineForm.elements.name_gu;
        else if (digits.length >= 6 && inlineForm.elements.mobile) target = inlineForm.elements.mobile;
        if (target) target.value = term;
        modalElement.addEventListener('shown.bs.modal', () => target?.focus(), { once: true });
        modal.show();
    };

    const render = (entities, term, available = true) => {
        results.replaceChildren();
        entities.forEach((entity) => {
            const button = document.createElement('button');
            button.type = 'button';
            button.className = 'customer-result';
            const name = document.createElement('strong');
            name.textContent = entity.name;
            const detail = document.createElement('span');
            detail.textContent = detailFor(entity);
            button.append(name, detail);
            button.addEventListener('click', () => selectEntity(entity));
            results.append(button);
        });
        if (!entities.length) {
            const empty = document.createElement(available ? 'button' : 'span');
            empty.className = 'customer-result-empty';
            empty.textContent = available ? `No ${key} found. Create “${term}”.` : 'Search is temporarily unavailable.';
            if (available) {
                empty.type = 'button';
                empty.addEventListener('click', () => openCreate(term, true));
            }
            results.append(empty);
        }
        results.hidden = false;
    };

    const runSearch = async () => {
        const term = search.value.trim();
        if (term.length < 2) { results.hidden = true; return; }
        request?.abort();
        request = new AbortController();
        const url = new URL(selector.dataset.searchUrl, window.location.origin);
        url.searchParams.set('q', term);
        try {
            const response = await fetch(url, { headers: { Accept: 'application/json' }, signal: request.signal });
            if (!response.ok) throw new Error('Search failed');
            const entities = (await response.json()).data || [];
            render(entities, term);
            if (!entities.length && term.length >= 3 && lastOpened !== term) {
                lastOpened = term;
                openCreate(term, true);
            }
        } catch (error) {
            if (error.name !== 'AbortError') render([], term, false);
        }
    };

    search.addEventListener('input', () => {
        if (search.value.trim() !== lastOpened) lastOpened = '';
        window.clearTimeout(timer);
        timer = window.setTimeout(runSearch, 300);
    });
    selector.querySelector('[data-entity-create]').addEventListener('click', () => openCreate(search.value));
    selector.querySelector('[data-entity-change]').addEventListener('click', () => {
        idInput.value = '';
        selected.classList.add('d-none');
        lookup.classList.remove('d-none');
        search.focus();
        selector.dispatchEvent(new CustomEvent('entity:cleared', { bubbles: true }));
    });

    inlineForm.querySelector('[data-inline-submit]').addEventListener('click', async () => {
        const invalid = inlineForm.querySelector(':invalid');
        if (invalid) { invalid.focus(); invalid.reportValidity(); return; }
        inlineErrors.classList.add('d-none');
        const submit = inlineForm.querySelector('[data-inline-submit]');
        submit.disabled = true;
        try {
            const payload = new FormData();
            inlineForm.querySelectorAll('[name]').forEach((field) => payload.append(field.name, field.value));
            const response = await fetch(selector.dataset.createUrl, {
                method: 'POST', headers: { Accept: 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content }, body: payload,
            });
            const json = await response.json();
            if (!response.ok) throw new Error(Object.values(json.errors || {}).flat().join(' ') || `Could not create ${key}.`);
            modal.hide();
            selectEntity(json[key]);
            window.BalmukundAlert?.fire({ title: `${key.charAt(0).toUpperCase() + key.slice(1)} created`, text: `The new ${key} is selected.`, confirmButtonText: 'Continue' });
        } catch (error) {
            inlineErrors.textContent = error.message;
            inlineErrors.classList.remove('d-none');
        } finally {
            submit.disabled = false;
        }
    });

    const parentForm = selector.closest('form');
    parentForm?.addEventListener('submit', (event) => {
        if (selector.dataset.required !== '0' && !idInput.value) {
            event.preventDefault();
            errorBox.textContent = `Select an existing ${key} or create a new one.`;
            errorBox.classList.remove('d-none');
            lookup.classList.remove('d-none');
            search.focus();
        }
    });
});
