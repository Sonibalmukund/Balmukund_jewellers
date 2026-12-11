import { Modal } from 'bootstrap';

const purchaseForm = document.getElementById('purchaseForm');

if (purchaseForm) {
    const initial = window.purchaseInitialData || { items: [], rates: {} };
    const itemsBody = document.getElementById('purchaseItems');
    const template = document.getElementById('purchaseItemTemplate');
    const rates = initial.rates || {};
    const purityOptions = {
        gold: ['24K/999', '22K/916', '20K', '18K/750'],
        silver: ['Silver'],
        platinum: ['950', '900'],
        other: ['Custom'],
    };
    let itemIndex = 0;

    const setPurities = (row, requested = '') => {
        const metal = row.querySelector('[data-field="metal_type"]').value;
        const purity = row.querySelector('[data-field="purity"]');
        const values = purityOptions[metal] || ['Custom'];
        const selected = metal === 'silver' ? 'Silver' : (values.includes(requested) ? requested : values[0]);
        purity.replaceChildren(...values.map((value) => {
            const option = document.createElement('option');
            option.value = value;
            option.textContent = value;
            option.selected = value === selected;
            return option;
        }));
        purity.classList.toggle('single-purity', metal === 'silver');
    };

    const applyRate = (row, force = false) => {
        const metal = row.querySelector('[data-field="metal_type"]').value;
        const purity = row.querySelector('[data-field="purity"]').value;
        const rate = row.querySelector('[data-field="rate_per_gram"]');
        const savedRate = rates[`${metal}|${purity}`];
        if (savedRate && (force || !rate.value)) rate.value = savedRate;
    };

    const addItem = (data = {}) => {
        const row = template.content.firstElementChild.cloneNode(true);
        const index = itemIndex++;
        row.querySelectorAll('[data-field]').forEach((input) => {
            input.name = `items[${index}][${input.dataset.field}]`;
        });

        const name = row.querySelector('[data-field="item_name"]');
        name.id = `purchase_item_${index}`;
        row.querySelector('[data-purchase-voice]').dataset.voiceTarget = `#${name.id}`;
        row.querySelector('[data-field="metal_type"]').value = data.metal_type || 'gold';
        setPurities(row, data.purity || (data.metal_type === 'silver' ? 'Silver' : '22K/916'));

        row.querySelectorAll('[data-field]').forEach((input) => {
            if (input.dataset.field !== 'metal_type' && input.dataset.field !== 'purity' && data[input.dataset.field] !== undefined) {
                input.value = data[input.dataset.field];
            }
        });

        row.querySelector('[data-field="metal_type"]').addEventListener('change', () => {
            setPurities(row);
            applyRate(row, true);
        });
        row.querySelector('[data-field="purity"]').addEventListener('change', () => applyRate(row, true));
        row.querySelector('[data-remove]').addEventListener('click', () => {
            if (itemsBody.children.length > 1) row.remove();
        });
        itemsBody.append(row);
        applyRate(row);
    };

    document.getElementById('addPurchaseItem').addEventListener('click', () => addItem());
    (initial.items || []).forEach(addItem);
    if (!itemsBody.children.length) addItem();

    const vendorId = document.getElementById('purchase_vendor_id');
    const lookup = document.getElementById('vendorLookup');
    const selected = document.getElementById('selectedVendor');
    const search = document.getElementById('vendor_search');
    const results = document.getElementById('vendorResults');
    const formMessage = document.getElementById('vendorFormMessage');
    const modalElement = document.getElementById('inlineVendorModal');
    const vendorModal = Modal.getOrCreateInstance(modalElement);
    const inlineForm = document.getElementById('inlineVendorForm');
    const inlineName = document.getElementById('inline_vendor_name');
    const inlineMobile = document.getElementById('inline_vendor_mobile');
    const inlineErrors = document.getElementById('inlineVendorErrors');
    const inlinePrompt = document.getElementById('inlineVendorPrompt');
    let timer;
    let request;
    let lastAutoOpenedTerm = '';

    const showMessage = (message) => {
        formMessage.textContent = message;
        formMessage.classList.remove('d-none');
    };

    const hideMessage = () => {
        formMessage.textContent = '';
        formMessage.classList.add('d-none');
    };

    const selectVendor = (vendor) => {
        vendorId.value = vendor.id;
        document.getElementById('selectedVendorName').textContent = vendor.name;
        document.getElementById('selectedVendorContact').textContent = vendor.mobile || vendor.gst_number || 'No contact added';
        selected.classList.remove('d-none');
        lookup.classList.add('d-none');
        results.hidden = true;
        search.value = '';
        search.setCustomValidity('');
        hideMessage();
    };

    const openInlineVendor = (term = '', automatically = false) => {
        const cleanTerm = term.trim();
        inlineForm.reset();
        inlineErrors.classList.add('d-none');
        inlinePrompt.textContent = automatically
            ? `No vendor found for “${cleanTerm}”. Enter the remaining details to create and select this vendor.`
            : '';
        inlinePrompt.classList.toggle('d-none', !automatically);
        const digits = cleanTerm.replace(/\D/g, '');
        const target = digits.length >= 6 ? inlineMobile : inlineName;
        target.value = cleanTerm;
        modalElement.addEventListener('shown.bs.modal', () => target.focus(), { once: true });
        vendorModal.show();
    };

    const renderVendors = (vendors, term, available = true) => {
        results.replaceChildren();
        vendors.forEach((vendor) => {
            const button = document.createElement('button');
            button.type = 'button';
            button.className = 'customer-result';
            const name = document.createElement('strong');
            name.textContent = vendor.name;
            const detail = document.createElement('span');
            detail.textContent = vendor.mobile || vendor.gst_number || 'No contact';
            button.append(name, detail);
            button.addEventListener('click', () => selectVendor(vendor));
            results.append(button);
        });
        if (!vendors.length) {
            const empty = document.createElement(available ? 'button' : 'span');
            empty.className = 'customer-result-empty';
            empty.textContent = available ? `No vendor found. Create “${term}” as a new vendor.` : 'Vendor search is unavailable. Please try again.';
            if (available) {
                empty.type = 'button';
                empty.addEventListener('click', () => openInlineVendor(term, true));
            }
            results.append(empty);
        }
        results.hidden = false;
    };

    const searchVendors = async () => {
        const term = search.value.trim();
        if (term.length < 2) {
            results.hidden = true;
            return;
        }
        request?.abort();
        request = new AbortController();
        const url = new URL(purchaseForm.dataset.vendorSearchUrl, window.location.origin);
        url.searchParams.set('q', term);
        try {
            const response = await fetch(url, { headers: { Accept: 'application/json' }, signal: request.signal });
            if (!response.ok) throw new Error('Search failed');
            const vendors = (await response.json()).data || [];
            renderVendors(vendors, term, true);
            if (!vendors.length && term.length >= 3 && lastAutoOpenedTerm !== term) {
                lastAutoOpenedTerm = term;
                openInlineVendor(term, true);
            }
        } catch (error) {
            if (error.name !== 'AbortError') renderVendors([], term, false);
        }
    };

    search.addEventListener('input', () => {
        search.setCustomValidity('');
        if (search.value.trim() !== lastAutoOpenedTerm) lastAutoOpenedTerm = '';
        window.clearTimeout(timer);
        timer = window.setTimeout(searchVendors, 300);
    });

    document.getElementById('changeVendor').addEventListener('click', () => {
        vendorId.value = '';
        selected.classList.add('d-none');
        lookup.classList.remove('d-none');
        search.focus();
    });
    document.getElementById('openInlineVendor').addEventListener('click', () => openInlineVendor(search.value));

    inlineForm.addEventListener('submit', async (event) => {
        event.preventDefault();
        inlineErrors.classList.add('d-none');
        if (!inlineForm.reportValidity()) return;

        if (window.BalmukundAlert) {
            const confirmation = await window.BalmukundAlert.fire({
                title: 'Create this vendor?',
                text: 'The vendor will be created and selected for this purchase.',
                showCancelButton: true,
                reverseButtons: true,
                confirmButtonText: 'Yes, create vendor',
                cancelButtonText: 'Cancel',
            });
            if (!confirmation.isConfirmed) return;
        }

        const submit = inlineForm.querySelector('[type="submit"]');
        submit.disabled = true;
        try {
            const response = await fetch(purchaseForm.dataset.inlineVendorUrl, {
                method: 'POST',
                headers: {
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                },
                body: new FormData(inlineForm),
            });
            const result = await response.json();
            if (!response.ok) {
                const errors = Object.values(result.errors || {}).flat();
                throw new Error(errors.join(' ') || 'Vendor could not be created. Please try again.');
            }
            selectVendor(result.vendor);
            vendorModal.hide();
            window.BalmukundAlert?.fire({ title: 'Vendor created', text: 'The new vendor is selected for this purchase.', confirmButtonText: 'Continue' });
        } catch (error) {
            inlineErrors.textContent = error.message;
            inlineErrors.classList.remove('d-none');
        } finally {
            submit.disabled = false;
        }
    });

    purchaseForm.addEventListener('submit', (event) => {
        if (!vendorId.value) {
            event.preventDefault();
            lookup.classList.remove('d-none');
            showMessage('Select an existing vendor or create a new vendor before saving this purchase.');
            const term = search.value.trim();
            if (term.length >= 2) openInlineVendor(term, true);
            else {
                search.setCustomValidity('Please select or create a vendor.');
                search.focus();
                search.reportValidity();
            }
        } else {
            hideMessage();
        }
    });
}
