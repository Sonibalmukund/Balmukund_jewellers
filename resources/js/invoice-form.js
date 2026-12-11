import { Modal } from 'bootstrap';

const form = document.getElementById('invoiceForm');

if (form) {
    const initialData = window.billingInitialData || { items: [], charges: [], catalogItems: [] };
    const catalogItems = initialData.catalogItems || [];
    const metalRates = initialData.metalRates || {};
    const itemTemplate = document.getElementById('invoiceItemTemplate');
    const chargeTemplate = document.getElementById('invoiceChargeTemplate');
    const itemsBody = document.getElementById('invoiceItems');
    const chargesList = document.getElementById('invoiceCharges');
    const noCharges = document.getElementById('noChargesMessage');
    const formMessage = document.getElementById('billingFormMessage');
    let itemIndex = 0;
    let chargeIndex = 0;

    const decimalInt = (value, scale = 2) => {
        const clean = String(value ?? '').replace(/,/g, '').trim();
        if (!/^\d*(\.\d*)?$/.test(clean) || clean === '') return 0n;
        const [whole = '0', fraction = ''] = clean.split('.');
        const normalized = (fraction + '0'.repeat(scale)).slice(0, scale);
        return BigInt(whole || '0') * (10n ** BigInt(scale)) + BigInt(normalized || '0');
    };

    const moneyText = (paise) => {
        const safe = paise < 0n ? 0n : paise;
        const value = Number(safe) / 100;
        return `₹${value.toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 })}`;
    };

    const itemFields = (row) => Object.fromEntries(
        Array.from(row.querySelectorAll('[data-field]')).map((input) => [input.dataset.field, input]),
    );

    const purityOptions = {
        gold: ['22K/916', '20K', '18K'],
        silver: ['Silver'],
        platinum: ['950', '900', 'Platinum'],
        other: ['Custom'],
    };

    const setPurities = (fields, selected) => {
        const values = [...(purityOptions[fields.metal_type.value] || [])];
        if (fields.metal_type.value === 'silver') selected = 'Silver';
        if (selected && !values.includes(selected)) values.unshift(selected);
        fields.purity.replaceChildren(...values.map((value) => {
            const option = document.createElement('option');
            option.value = value;
            option.textContent = value;
            option.selected = value === selected;
            return option;
        }));
    };

    const applyDailyRate = (fields, force = false) => {
        const rate = metalRates[`${fields.metal_type.value}|${fields.purity.value}`];
        if (rate && (force || !fields.rate_per_gram.value)) fields.rate_per_gram.value = rate;
    };

    const applySmartVoice = (row, transcript) => {
        const fields = itemFields(row);
        const text = transcript.toLowerCase();
        if (/silver|ચાંદી|चांदी/.test(text)) fields.metal_type.value = 'silver';
        else if (/platinum|પ્લેટિનમ|प्लैटिनम/.test(text)) fields.metal_type.value = 'platinum';
        else if (/gold|સોનું|સોના|सोना|गोल्ड/.test(text)) fields.metal_type.value = 'gold';
        const purityMatch = text.match(/\b(24|22|20|18)\s*(?:k|carat|karat|કેરેટ|कैरेट)?\b/) || text.match(/\b(999|950|925|916|750)\b/);
        const purity = purityMatch?.[1];
        setPurities(fields, fields.metal_type.value === 'silver'
            ? 'Silver'
            : (purity ? (['24', '22', '20', '18'].includes(purity) ? `${purity}K${purity === '22' ? '/916' : ''}` : purity) : fields.purity.value));
        populateCatalogue(row);
        const weight = text.match(/(\d+(?:\.\d+)?)\s*(?:gram|grams|gm|g|ગ્રામ|ग्राम)\b/);
        const rate = text.match(/(?:rate|ભાવ|દર|रेट)\s*(?:is|છે)?\s*₹?\s*(\d+(?:\.\d+)?)/) || text.match(/₹?\s*(\d+(?:\.\d+)?)\s*(?:rate|ભાવ|દર|रेट)/);
        if (weight) fields.weight_grams.value = weight[1];
        if (rate) fields.rate_per_gram.value = rate[1]; else applyDailyRate(fields);
        fields.pricing_type.value = 'weight';
        updatePricingState(row);
        calculateItem(row);
    };

    const catalogueName = (item) => item.name_gu || item.name_en || item.sku;

    const populateCatalogue = (row, selectedId = '') => {
        const fields = itemFields(row);
        const select = row.querySelector('[data-catalog-select]');
        const options = catalogItems.filter((item) => item.metal_type === fields.metal_type.value);
        select.replaceChildren();
        const custom = document.createElement('option');
        custom.value = '';
        custom.textContent = 'Custom item';
        select.append(custom);
        options.forEach((item) => {
            const option = document.createElement('option');
            option.value = String(item.id);
            option.textContent = `${catalogueName(item)} · ${item.metal_type === 'silver' ? 'Silver' : item.default_purity}`;
            select.append(option);
        });
        select.value = selectedId ? String(selectedId) : '';
    };

    const applyCatalogueItem = (row, itemId) => {
        const fields = itemFields(row);
        const item = catalogItems.find((candidate) => String(candidate.id) === String(itemId));
        if (!item) {
            fields.catalog_item_id.value = '';
            return;
        }
        fields.catalog_item_id.value = item.id;
        fields.metal_type.value = item.metal_type;
        fields.item_name.value = catalogueName(item);
        setPurities(fields, item.metal_type === 'silver' ? 'Silver' : item.default_purity);
        fields.pricing_type.value = item.pricing_type;
        fields.rate_per_gram.value = item.default_rate_per_gram || '';
        fields.tag_price.value = item.default_price || '';
        populateCatalogue(row, item.id);
        updatePricingState(row);
        calculateItem(row);
    };

    const calculateItem = (row) => {
        const fields = itemFields(row);
        let total = 0n;
        if (fields.pricing_type.value === 'weight') {
            const weightMilli = decimalInt(fields.weight_grams.value, 3);
            const ratePaise = decimalInt(fields.rate_per_gram.value, 2);
            total = (weightMilli * ratePaise + 500n) / 1000n;
        } else {
            const price = decimalInt(fields.tag_price.value, 2);
            total = fields.pricing_type.value === 'piece'
                ? price * BigInt(Math.max(1, Number.parseInt(fields.quantity.value || '1', 10)))
                : price;
        }
        row.dataset.linePaise = String(total);
        row.querySelector('[data-line-total]').textContent = moneyText(total);
        calculateSummary();
    };

    const updatePricingState = (row) => {
        const fields = itemFields(row);
        const weightPricing = fields.pricing_type.value === 'weight';
        fields.weight_grams.disabled = false;
        fields.rate_per_gram.disabled = false;
        fields.tag_price.disabled = false;
        fields.weight_grams.required = weightPricing;
        fields.rate_per_gram.required = weightPricing;
        fields.tag_price.required = !weightPricing;
        fields.weight_grams.setCustomValidity('');
        fields.rate_per_gram.setCustomValidity('');
        fields.tag_price.setCustomValidity('');
        fields.tag_price.placeholder = weightPricing ? 'Type to use fixed' : 'Manual amount';
        row.classList.toggle('is-fixed-pricing', !weightPricing);
    };

    const addItem = (data = {}) => {
        const row = itemTemplate.content.firstElementChild.cloneNode(true);
        const index = itemIndex++;
        const fields = itemFields(row);
        Object.entries(fields).forEach(([name, input]) => {
            input.name = `items[${index}][${name}]`;
            if (data[name] !== undefined && data[name] !== null) input.value = data[name];
        });
        fields.metal_type.value = data.metal_type || 'gold';
        setPurities(fields, data.purity || (fields.metal_type.value === 'gold' ? '22K/916' : '925'));
        fields.pricing_type.value = data.pricing_type || 'weight';
        applyDailyRate(fields);
        populateCatalogue(row, data.catalog_item_id || '');
        fields.item_name.id = `item_name_${index}`;
        row.querySelector('[data-item-voice]').dataset.voiceTarget = `#${fields.item_name.id}`;

        fields.metal_type.addEventListener('change', () => {
            if (fields.catalog_item_id.value) {
                fields.catalog_item_id.value = '';
                fields.item_name.value = '';
            }
            setPurities(fields);
            applyDailyRate(fields, true);
            populateCatalogue(row);
            calculateItem(row);
        });
        row.querySelector('[data-catalog-select]').addEventListener('change', (event) => {
            applyCatalogueItem(row, event.target.value);
        });
        fields.purity.addEventListener('change', () => { applyDailyRate(fields, true); calculateItem(row); });
        fields.item_name.addEventListener('voice:result', (event) => applySmartVoice(row, event.detail.transcript));
        fields.tag_price.addEventListener('input', () => {
            if (fields.tag_price.value.trim() !== '' && fields.pricing_type.value === 'weight') {
                fields.pricing_type.value = 'fixed';
                updatePricingState(row);
            }
        });
        row.addEventListener('input', () => calculateItem(row));
        row.addEventListener('change', () => {
            updatePricingState(row);
            calculateItem(row);
        });
        row.querySelector('[data-remove-item]').addEventListener('click', () => {
            if (itemsBody.querySelectorAll('[data-item-row]').length <= 1) return;
            row.remove();
            updateItemNumbers();
            calculateSummary();
        });

        itemsBody.append(row);
        updatePricingState(row);
        updateItemNumbers();
        calculateItem(row);
    };

    const updateItemNumbers = () => {
        itemsBody.querySelectorAll('[data-item-row]').forEach((row, index) => {
            row.querySelector('[data-item-number]').textContent = index + 1;
        });
    };

    const addCharge = (data = {}) => {
        const row = chargeTemplate.content.firstElementChild.cloneNode(true);
        const index = chargeIndex++;
        const chargeName = row.querySelector('[data-charge-field="charge_name"]');
        const chargeVoice = row.querySelector('[data-charge-voice]');
        chargeName.id = `charge_name_${index}`;
        chargeVoice.dataset.voiceTarget = `#${chargeName.id}`;
        row.querySelectorAll('[data-charge-field]').forEach((input) => {
            const name = input.dataset.chargeField;
            input.name = `charges[${index}][${name}]`;
            if (data[name] !== undefined) input.value = data[name];
            input.addEventListener('input', calculateSummary);
            input.addEventListener('change', calculateSummary);
        });
        row.querySelector('[data-remove-charge]').addEventListener('click', () => {
            row.remove();
            noCharges.hidden = chargesList.children.length > 0;
            calculateSummary();
        });
        chargesList.append(row);
        noCharges.hidden = true;
        calculateSummary();
    };

    function calculateSummary() {
        const subtotal = Array.from(itemsBody.querySelectorAll('[data-item-row]'))
            .reduce((sum, row) => sum + BigInt(row.dataset.linePaise || '0'), 0n);
        const charges = Array.from(chargesList.querySelectorAll('[data-charge-field="amount"]'))
            .reduce((sum, input) => sum + decimalInt(input.value, 2), 0n);
        const discount = decimalInt(document.getElementById('discount_total').value, 2);
        const tax = decimalInt(document.getElementById('tax_total').value, 2);
        const paid = decimalInt(document.getElementById('initial_amount').value, 2);
        const adjustment = decimalInt(document.getElementById('initial_kasar').value, 2);
        const beforeDiscount = subtotal + charges + tax;
        const oldGross = decimalInt(document.getElementById('old_gross').value, 3);
        const oldDeduction = decimalInt(document.getElementById('old_deduction').value, 2);
        const oldRate = decimalInt(document.getElementById('old_rate').value, 2);
        const oldNet = oldGross * (10000n - (oldDeduction > 10000n ? 10000n : oldDeduction)) / 10000n;
        const oldCredit = (oldNet * oldRate + 500n) / 1000n;
        const grand = beforeDiscount - discount - oldCredit;
        const due = grand - paid - adjustment;
        const discountInput = document.getElementById('discount_total');
        const paidInput = document.getElementById('initial_amount');
        const adjustmentInput = document.getElementById('initial_kasar');
        const paymentMethod = document.getElementById('payment_method');

        discountInput.setCustomValidity(discount > beforeDiscount
            ? 'ડિસ્કાઉન્ટ ઇન્વૉઇસની કુલ રકમથી વધારે હોઈ શકે નહીં.'
            : '');
        paidInput.setCustomValidity(adjustment > 0n && paid <= 0n
            ? 'કસર ઉમેરતા પહેલાં પ્રાપ્ત રકમ દાખલ કરો.'
            : (paid + adjustment > grand ? 'પ્રાપ્ત રકમ અને કસર ઇન્વૉઇસની કુલ રકમથી વધારે હોઈ શકે નહીં.' : ''));
        adjustmentInput.setCustomValidity(paid + adjustment > grand
            ? 'પ્રાપ્ત રકમ અને કસર ઇન્વૉઇસની કુલ રકમથી વધારે હોઈ શકે નહીં.'
            : '');
        paymentMethod.required = paid > 0n;

        document.getElementById('summarySubtotal').textContent = moneyText(subtotal);
        document.getElementById('summaryCharges').textContent = moneyText(charges);
        document.getElementById('summaryGrand').textContent = moneyText(grand);
        document.getElementById('summaryOldGold').textContent = `-${moneyText(oldCredit)}`;
        document.getElementById('oldGoldValue').textContent = moneyText(oldCredit);
        document.getElementById('oldGoldNet').textContent = `Net ${(Number(oldNet) / 1000).toFixed(3)} g`;
        document.getElementById('summaryPaid').textContent = moneyText(paid);
        document.getElementById('summaryKasar').textContent = moneyText(adjustment);
        document.getElementById('summaryDue').textContent = moneyText(due);
        document.getElementById('submitDue').textContent = `Due ${moneyText(due)}`;
    }

    initialData.items.forEach(addItem);
    if (!initialData.items.length) addItem();
    initialData.charges.forEach(addCharge);
    document.querySelectorAll('[data-add-item]').forEach((button) => button.addEventListener('click', () => addItem({
        metal_type: button.dataset.addItem,
        purity: button.dataset.addItem === 'silver' ? 'Silver' : (button.dataset.addItem === 'platinum' ? '950' : (button.dataset.addItem === 'other' ? 'Custom' : '22K/916')),
    })));
    document.getElementById('addCharge').addEventListener('click', () => addCharge());
    document.getElementById('addHallmark').addEventListener('click', () => addCharge({
        charge_name: '916 Hallmark Fee', charge_type: 'hallmark', amount: '',
    }));
    ['discount_total', 'tax_total', 'initial_amount', 'initial_kasar', 'old_gross', 'old_deduction', 'old_rate'].forEach((id) => document.getElementById(id).addEventListener('input', calculateSummary));
    ['old_metal', 'old_purity'].forEach((id) => document.getElementById(id).addEventListener('change', () => {
        const rate = metalRates[`${document.getElementById('old_metal').value}|${document.getElementById('old_purity').value}`];
        if (rate) document.getElementById('old_rate').value = rate;
        calculateSummary();
    }));

    const customerId = document.getElementById('customer_id');
    const lookup = document.getElementById('customerLookup');
    const selected = document.getElementById('selectedCustomer');
    const search = document.getElementById('customer_search');
    const results = document.getElementById('customerResults');
    const inlineModalElement = document.getElementById('inlineCustomerModal');
    const inlineModal = Modal.getOrCreateInstance(inlineModalElement);
    const inlineForm = document.getElementById('inlineCustomerForm');
    const inlineErrors = document.getElementById('inlineCustomerErrors');
    const inlinePrompt = document.getElementById('inlineCustomerPrompt');
    const inlineNameEn = document.getElementById('inline_name_en');
    const inlineNameGu = document.getElementById('inline_name_gu');
    const inlineMobile = document.getElementById('inline_mobile');
    let searchTimer;
    let searchRequest;
    let lastAutoOpenedTerm = '';

    const showFormMessage = (message) => {
        formMessage.textContent = message;
        formMessage.classList.remove('d-none');
    };

    const hideFormMessage = () => {
        formMessage.classList.add('d-none');
        formMessage.textContent = '';
    };

    const openInlineCustomer = (term, automatically = false) => {
        const cleanTerm = term.trim();
        inlineForm.reset();
        inlineForm.querySelectorAll('input').forEach((input) => input.setCustomValidity(''));
        inlineErrors.classList.add('d-none');
        inlinePrompt.textContent = automatically
            ? `“${cleanTerm}” નામનો ગ્રાહક મળ્યો નથી. ગ્રાહક બનાવવા અને પસંદ કરવા બાકીની વિગતો ભરો.`
            : '';
        inlinePrompt.classList.toggle('d-none', !automatically);

        const digits = cleanTerm.replace(/\D/g, '');
        let target = document.getElementById('inline_name_en');
        if (digits.length >= 10 && !/[A-Za-z\u0A80-\u0AFF]/.test(cleanTerm)) {
            target = document.getElementById('inline_mobile');
        } else if (/[\u0A80-\u0AFF]/.test(cleanTerm)) {
            target = document.getElementById('inline_name_gu');
        }
        target.value = cleanTerm;
        inlineModalElement.addEventListener('shown.bs.modal', () => target.focus(), { once: true });
        inlineModal.show();
    };

    const selectCustomer = (customer) => {
        customerId.value = customer.id;
        document.getElementById('selectedCustomerName').textContent = customer.name;
        document.getElementById('selectedCustomerMobile').textContent = customer.mobile;
        selected.classList.remove('d-none');
        lookup.classList.add('d-none');
        results.hidden = true;
        search.value = '';
        search.setCustomValidity('');
        hideFormMessage();
    };

    const renderCustomers = (customers, term, offerCreation = false) => {
        results.replaceChildren();
        customers.forEach((customer) => {
            const button = document.createElement('button');
            button.type = 'button';
            button.className = 'customer-result';
            button.setAttribute('role', 'option');
            const name = document.createElement('strong');
            name.textContent = customer.name;
            const mobileText = document.createElement('span');
            mobileText.textContent = customer.mobile;
            button.append(name, mobileText);
            button.addEventListener('click', () => selectCustomer(customer));
            results.append(button);
        });
        if (!customers.length) {
            const empty = document.createElement(offerCreation ? 'button' : 'span');
            empty.className = 'customer-result-empty';
            if (offerCreation) {
                empty.type = 'button';
                empty.textContent = `ગ્રાહક મળ્યો નથી. “${term}” ને નવા ગ્રાહક તરીકે બનાવો.`;
                empty.addEventListener('click', () => openInlineCustomer(term, true));
            } else {
                empty.textContent = 'ગ્રાહક શોધ અત્યારે ઉપલબ્ધ નથી. ફરી પ્રયાસ કરો.';
            }
            results.append(empty);
        }
        results.hidden = false;
    };

    const searchCustomers = async () => {
        const term = search.value.trim();
        if (term.length < 2) { results.hidden = true; return; }
        searchRequest?.abort();
        searchRequest = new AbortController();
        const url = new URL(form.dataset.customerSearchUrl, window.location.origin);
        url.searchParams.set('q', term);
        try {
            const response = await fetch(url, { headers: { Accept: 'application/json' }, signal: searchRequest.signal });
            if (!response.ok) throw new Error('Search failed');
            const customers = (await response.json()).data || [];
            renderCustomers(customers, term, true);
            if (!customers.length && term.length >= 3 && lastAutoOpenedTerm !== term) {
                lastAutoOpenedTerm = term;
                openInlineCustomer(term, true);
            }
        } catch (error) {
            if (error.name !== 'AbortError') renderCustomers([], term, false);
        }
    };

    search.addEventListener('input', () => {
        search.setCustomValidity('');
        if (search.value.trim() !== lastAutoOpenedTerm) lastAutoOpenedTerm = '';
        window.clearTimeout(searchTimer);
        searchTimer = window.setTimeout(searchCustomers, 300);
    });
    document.getElementById('changeCustomer').addEventListener('click', () => {
        customerId.value = '';
        selected.classList.add('d-none');
        lookup.classList.remove('d-none');
        search.focus();
    });
    document.querySelector('[data-bs-target="#inlineCustomerModal"]').addEventListener('click', () => {
        inlineForm.reset();
        inlineForm.querySelectorAll('input').forEach((input) => input.setCustomValidity(''));
        inlinePrompt.classList.add('d-none');
        inlineErrors.classList.add('d-none');
    });

    [inlineNameEn, inlineNameGu].forEach((field) => field.addEventListener('input', () => {
        inlineNameEn.setCustomValidity('');
    }));
    inlineMobile.addEventListener('input', () => inlineMobile.setCustomValidity(''));

    inlineForm.addEventListener('submit', async (event) => {
        event.preventDefault();
        const hasName = inlineNameEn.value.trim() !== '' || inlineNameGu.value.trim() !== '';
        const mobileDigits = inlineMobile.value.replace(/\D/g, '').replace(/^91(?=\d{10}$)/, '');
        inlineNameEn.setCustomValidity(hasName
            ? ''
            : 'કૃપા કરીને અંગ્રેજી અથવા ગુજરાતી નામમાંથી ઓછામાં ઓછું એક નામ દાખલ કરો.');
        inlineMobile.setCustomValidity(mobileDigits.length === 10
            ? ''
            : 'કૃપા કરીને માન્ય 10 અંકનો ભારતીય મોબાઇલ નંબર દાખલ કરો.');
        const invalidField = inlineForm.querySelector(':invalid');
        if (invalidField) {
            invalidField.focus();
            invalidField.reportValidity();
            return;
        }

        if (window.BalmukundAlert) {
            const confirmation = await window.BalmukundAlert.fire({
                title: 'Create this customer?',
                text: 'The customer will be created and selected for this bill.',
                showCancelButton: true,
                reverseButtons: true,
                confirmButtonText: 'Yes, create customer',
                cancelButtonText: 'Cancel',
            });
            if (!confirmation.isConfirmed) return;
        }

        inlineErrors.classList.add('d-none');
        const submit = inlineForm.querySelector('[type="submit"]');
        submit.disabled = true;
        try {
            const response = await fetch(form.dataset.inlineCustomerUrl, {
                method: 'POST',
                headers: {
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                },
                body: new FormData(inlineForm),
            });
            const result = await response.json();
            if (!response.ok) {
                const fieldMessages = {
                    name_en: 'કૃપા કરીને અંગ્રેજી અથવા ગુજરાતી નામમાંથી ઓછામાં ઓછું એક નામ દાખલ કરો.',
                    name_gu: 'કૃપા કરીને અંગ્રેજી અથવા ગુજરાતી નામમાંથી ઓછામાં ઓછું એક નામ દાખલ કરો.',
                    mobile: 'કૃપા કરીને માન્ય અને નોંધાયેલ ન હોય એવો 10 અંકનો મોબાઇલ નંબર દાખલ કરો.',
                    email: 'કૃપા કરીને માન્ય ઇમેઇલ સરનામું દાખલ કરો.',
                };
                const messages = Object.keys(result.errors || {}).map((field) => fieldMessages[field])
                    .filter(Boolean);
                throw new Error([...new Set(messages)].join(' ') || 'ગ્રાહક બનાવી શકાયો નથી. ફરી પ્રયાસ કરો.');
            }
            selectCustomer(result.customer);
            inlineForm.reset();
            inlineModal.hide();
            window.BalmukundAlert?.fire({
                title: 'Customer created',
                text: 'The new customer is selected for this bill.',
                confirmButtonText: 'Continue',
            });
        } catch (error) {
            inlineErrors.textContent = error.message;
            inlineErrors.classList.remove('d-none');
        } finally {
            submit.disabled = false;
        }
    });

    document.getElementById('saveInvoice').addEventListener('click', (event) => {
        if (!customerId.value) {
            event.preventDefault();
            lookup.classList.remove('d-none');
            const term = search.value.trim();
            showFormMessage('ઇન્વૉઇસ બનાવવા પહેલાં હાલનો ગ્રાહક પસંદ કરો અથવા નવા ગ્રાહકની વિગતો પૂર્ણ કરો.');
            if (term.length >= 2) {
                openInlineCustomer(term, true);
            } else {
                search.setCustomValidity('કૃપા કરીને ગ્રાહક પસંદ કરો અથવા નવો ગ્રાહક બનાવો.');
                search.focus();
                search.reportValidity();
            }
            return;
        }

        const invalidField = form.querySelector(':invalid');
        if (invalidField) {
            event.preventDefault();
            showFormMessage(invalidField.dataset.field === 'item_name'
                ? 'દરેક દાગીનાની વસ્તુનું વર્ણન લખો અથવા બોલો.'
                : 'ઇન્વૉઇસ બનાવવા પહેલાં હાઇલાઇટ કરેલી જરૂરી માહિતી ભરો.');
            invalidField.focus();
            invalidField.reportValidity();
        }
    });

    form.addEventListener('submit', (event) => {
        if (!customerId.value) {
            event.preventDefault();
            lookup.classList.remove('d-none');
            search.focus();
            search.setCustomValidity('કૃપા કરીને ગ્રાહક પસંદ કરો અથવા નવો ગ્રાહક બનાવો.');
            search.reportValidity();
        } else {
            hideFormMessage();
        }
    });

    calculateSummary();
}
