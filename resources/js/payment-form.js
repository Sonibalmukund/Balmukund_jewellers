import { Modal } from 'bootstrap';

const paymentForm = document.getElementById('paymentForm');

if (paymentForm) {
    const search = document.getElementById('payment_customer_search');
    const results = document.getElementById('paymentCustomerResults');
    const inlineModalElement = document.getElementById('paymentCustomerModal');
    const inlineModal = inlineModalElement ? Modal.getOrCreateInstance(inlineModalElement) : null;
    const inlineForm = document.getElementById('paymentInlineCustomerForm');
    const inlineErrors = document.getElementById('paymentInlineCustomerErrors');
    const inlinePrompt = document.getElementById('paymentInlineCustomerPrompt');
    const inlineNameEn = document.getElementById('payment_inline_name_en');
    const inlineNameGu = document.getElementById('payment_inline_name_gu');
    const inlineMobile = document.getElementById('payment_inline_mobile');
    let searchTimer;

    const closeResults = () => {
        if (!results) return;
        results.hidden = true;
        results.replaceChildren();
    };

    const selectCustomer = (customer) => {
        const url = new URL(window.location.href);
        url.search = '';
        url.searchParams.set('customer', customer.id);
        window.location.assign(url);
    };

    const openInlineCustomer = (term = '') => {
        if (!inlineForm || !inlineModal) return;
        inlineForm.reset();
        inlineErrors.classList.add('d-none');
        inlinePrompt.classList.toggle('d-none', term === '');
        inlinePrompt.textContent = term ? `No existing customer matched “${term}”. Create and select a new customer.` : '';
        if (term) {
            if (/^[\p{Script=Gujarati}\s]+$/u.test(term)) inlineNameGu.value = term;
            else inlineNameEn.value = term;
        }
        inlineModal.show();
    };

    const renderResults = (customers) => {
        if (!results) return;
        results.replaceChildren();
        if (!customers.length) {
            const empty = document.createElement('button');
            empty.type = 'button';
            empty.className = 'customer-result-empty';
            empty.textContent = 'No matching customer. Create new customer.';
            empty.addEventListener('click', () => openInlineCustomer(search?.value.trim() || ''));
            results.append(empty);
        } else {
            customers.forEach((customer) => {
                const button = document.createElement('button');
                button.type = 'button';
                button.className = 'customer-result';
                const name = document.createElement('strong');
                name.textContent = customer.name;
                const mobile = document.createElement('span');
                mobile.textContent = customer.mobile;
                button.append(name, mobile);
                button.addEventListener('click', () => selectCustomer(customer));
                results.append(button);
            });
        }
        results.hidden = false;
    };

    const findCustomers = async () => {
        const term = search?.value.trim() || '';
        if (term.length < 2) {
            closeResults();
            return;
        }
        const url = new URL(paymentForm.dataset.customerSearchUrl, window.location.origin);
        url.searchParams.set('q', term);
        try {
            const response = await fetch(url, { headers: { Accept: 'application/json' } });
            if (!response.ok) throw new Error('Customer search failed.');
            renderResults((await response.json()).data || []);
        } catch {
            renderResults([]);
        }
    };

    search?.addEventListener('input', () => {
        window.clearTimeout(searchTimer);
        searchTimer = window.setTimeout(findCustomers, 250);
    });
    document.addEventListener('click', (event) => {
        if (!document.getElementById('paymentCustomerLookup')?.contains(event.target)) closeResults();
    });
    document.querySelectorAll('[data-payment-new-customer]').forEach((button) => button.addEventListener('click', () => {
        inlineForm?.reset();
        inlineErrors?.classList.add('d-none');
        inlinePrompt?.classList.add('d-none');
    }));
    [inlineNameEn, inlineNameGu].filter(Boolean).forEach((field) => field.addEventListener('input', () => {
        inlineNameEn.setCustomValidity('');
    }));
    inlineMobile?.addEventListener('input', () => inlineMobile.setCustomValidity(''));

    inlineForm?.addEventListener('submit', async (event) => {
        event.preventDefault();
        const hasName = inlineNameEn.value.trim() !== '' || inlineNameGu.value.trim() !== '';
        const mobileDigits = inlineMobile.value.replace(/\D/g, '').replace(/^91(?=\d{10}$)/, '');
        inlineNameEn.setCustomValidity(hasName ? '' : 'કૃપા કરીને અંગ્રેજી અથવા ગુજરાતી નામમાંથી ઓછામાં ઓછું એક નામ દાખલ કરો.');
        inlineMobile.setCustomValidity(mobileDigits.length === 10 ? '' : 'કૃપા કરીને માન્ય 10 અંકનો ભારતીય મોબાઇલ નંબર દાખલ કરો.');
        const invalidField = inlineForm.querySelector(':invalid');
        if (invalidField) {
            invalidField.focus();
            invalidField.reportValidity();
            return;
        }

        if (window.BalmukundAlert) {
            const confirmation = await window.BalmukundAlert.fire({
                title: 'Create this customer?',
                text: 'The customer will be created and selected for this payment.',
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
            const response = await fetch(paymentForm.dataset.inlineCustomerUrl, {
                method: 'POST',
                headers: {
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                },
                body: new FormData(inlineForm),
            });
            const result = await response.json();
            if (!response.ok) {
                const messages = Object.values(result.errors || {}).flat();
                throw new Error(messages.join(' ') || 'Customer could not be created. Please try again.');
            }
            inlineModal.hide();
            selectCustomer(result.customer);
            window.BalmukundAlert?.fire({
                title: 'Customer created',
                text: 'The new customer is selected for this payment.',
                confirmButtonText: 'Continue',
            });
        } catch (error) {
            inlineErrors.textContent = error.message;
            inlineErrors.classList.remove('d-none');
        } finally {
            submit.disabled = false;
        }
    });

    const amountInput = document.getElementById('payment_amount');
    const allocationInputs = Array.from(paymentForm.querySelectorAll('[data-allocation-amount]'));
    const adjustmentInputs = Array.from(paymentForm.querySelectorAll('[data-adjustment-amount]'));
    const autoAllocationRow = paymentForm.querySelector('[data-auto-allocation="1"]');
    let autoAllocationEnabled = Boolean(autoAllocationRow);
    const allowAdvances = paymentForm.dataset.allowAdvances === '1';
    const money = (value) => `₹${Math.max(0, value).toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 })}`;

    const calculate = () => {
        if (!amountInput) return;
        const payment = Number.parseFloat(amountInput.value) || 0;
        const allocated = allocationInputs.reduce((total, input) => total + (Number.parseFloat(input.value) || 0), 0);
        const adjustment = adjustmentInputs.reduce((total, input) => total + (Number.parseFloat(input.value) || 0), 0);
        const advance = payment - allocated;
        const invalid = allocated > payment + 0.001;
        const incomplete = !allowAdvances && Math.abs(advance) > 0.001;
        amountInput.setCustomValidity(invalid
            ? 'ફાળવેલ રકમ પ્રાપ્ત રકમથી વધારે હોઈ શકે નહીં.'
            : (incomplete ? 'સંપૂર્ણ પ્રાપ્ત રકમ ઇન્વૉઇસમાં ફાળવો.' : ''));
        paymentForm.querySelectorAll('[data-allocation-row]').forEach((row) => {
            const rowAllocation = Number.parseFloat(row.querySelector('[data-allocation-amount]').value) || 0;
            const adjustmentInput = row.querySelector('[data-adjustment-amount]');
            const rowAdjustment = Number.parseFloat(adjustmentInput.value) || 0;
            adjustmentInput.setCustomValidity(rowAllocation + rowAdjustment > Number.parseFloat(row.dataset.due) + 0.001
                ? 'ચુકવણી અને કસર મળીને બાકી રકમથી વધારે હોઈ શકે નહીં.'
                : '');
        });
        document.getElementById('paymentAmountSummary').textContent = money(payment);
        document.getElementById('allocatedAmountSummary').textContent = money(allocated);
        document.getElementById('adjustmentAmountSummary').textContent = money(adjustment);
        document.getElementById('settlementAmountSummary').textContent = money(allocated + adjustment);
        document.getElementById('advanceAmountSummary').textContent = money(advance);
        document.getElementById('paymentSubmitTotal').textContent = money(payment);
    };

    const capAllocationsToPayment = () => {
        let remaining = Math.max(0, Number.parseFloat(amountInput?.value) || 0);
        allocationInputs.forEach((input) => {
            const current = Math.max(0, Number.parseFloat(input.value) || 0);
            const capped = Math.min(current, remaining);
            if (current > capped) input.value = capped > 0 ? capped.toFixed(2) : '';
            remaining -= capped;
        });
    };

    const syncAutoAllocation = () => {
        if (!autoAllocationEnabled || !autoAllocationRow || !amountInput) return false;
        const payment = Math.max(0, Number.parseFloat(amountInput.value) || 0);
        const due = Number.parseFloat(autoAllocationRow.dataset.due) || 0;
        const adjustment = Number.parseFloat(autoAllocationRow.querySelector('[data-adjustment-amount]').value) || 0;
        const allocation = Math.min(payment, Math.max(0, due - adjustment));
        autoAllocationRow.querySelector('[data-allocation-amount]').value = allocation > 0 ? allocation.toFixed(2) : '';
        return true;
    };

    allocationInputs.forEach((input) => input.addEventListener('input', () => {
        if (input.closest('[data-auto-allocation]') === autoAllocationRow) autoAllocationEnabled = false;
        calculate();
    }));
    adjustmentInputs.forEach((input) => input.addEventListener('input', () => {
        if (input.closest('[data-auto-allocation]') === autoAllocationRow) syncAutoAllocation();
        calculate();
    }));
    amountInput?.addEventListener('input', () => {
        if (!syncAutoAllocation()) capAllocationsToPayment();
        calculate();
    });
    paymentForm.querySelectorAll('[data-fill-due]').forEach((button) => {
        button.addEventListener('click', () => {
            const row = button.closest('[data-allocation-row]');
            const adjustment = Number.parseFloat(row.querySelector('[data-adjustment-amount]').value) || 0;
            row.querySelector('[data-allocation-amount]').value = Math.max(0, Number.parseFloat(row.dataset.due) - adjustment).toFixed(2);
            const allocated = allocationInputs.reduce((total, input) => total + (Number.parseFloat(input.value) || 0), 0);
            amountInput.value = allocated.toFixed(2);
            calculate();
        });
    });
    paymentForm.querySelectorAll('[data-fill-kasar]').forEach((button) => {
        button.addEventListener('click', () => {
            const row = button.closest('[data-allocation-row]');
            const allocated = Number.parseFloat(row.querySelector('[data-allocation-amount]').value) || 0;
            row.querySelector('[data-adjustment-amount]').value = Math.max(0, Number.parseFloat(row.dataset.due) - allocated).toFixed(2);
            calculate();
        });
    });
    calculate();
}
