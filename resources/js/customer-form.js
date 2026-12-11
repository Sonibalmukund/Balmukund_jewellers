const customerForm = document.querySelector('[data-customer-form]');

if (customerForm) {
    const nameEn = customerForm.querySelector('#name_en');
    const nameGu = customerForm.querySelector('#name_gu');
    const mobile = customerForm.querySelector('#mobile');
    const feedback = customerForm.querySelector('#duplicateFeedback');
    const duplicateUrl = customerForm.dataset.duplicateUrl;
    const customerId = customerForm.dataset.customerId;
    let timer;
    let request;
    let duplicateBlocked = false;

    const normalizedMobile = () => {
        let digits = mobile.value.replace(/\D/g, '');
        if (digits.length === 12 && digits.startsWith('91')) digits = digits.slice(2);
        return digits;
    };

    const showFeedback = (message = '', state = '') => {
        feedback.textContent = message;
        feedback.className = `duplicate-feedback${state ? ` is-${state}` : ''}`;
    };

    const validateNames = () => {
        const valid = nameEn.value.trim() !== '' || nameGu.value.trim() !== '';
        nameEn.setCustomValidity(valid ? '' : 'કૃપા કરીને અંગ્રેજી અથવા ગુજરાતી નામમાંથી ઓછામાં ઓછું એક નામ દાખલ કરો.');

        return valid;
    };

    const validateMobile = () => {
        if (mobile.value.trim() === '') {
            mobile.setCustomValidity('');
            return false;
        }
        const valid = normalizedMobile().length === 10;
        mobile.setCustomValidity(!valid
            ? 'કૃપા કરીને માન્ય 10 અંકનો ભારતીય મોબાઇલ નંબર દાખલ કરો.'
            : (duplicateBlocked ? 'આ મોબાઇલ નંબર પહેલેથી નોંધાયેલ છે.' : ''));

        return valid && !duplicateBlocked;
    };

    const checkDuplicate = async () => {
        if (normalizedMobile().length !== 10) {
            if (mobile.value.trim() === '') {
                mobile.setCustomValidity('');
                showFeedback();
            } else {
                validateMobile();
                showFeedback('માન્ય 10 અંકનો ભારતીય મોબાઇલ નંબર દાખલ કરો.', 'warning');
            }
            return;
        }

        request?.abort();
        request = new AbortController();
        const url = new URL(duplicateUrl, window.location.origin);
        url.searchParams.set('mobile', mobile.value);
        if (customerId) url.searchParams.set('except', customerId);
        showFeedback('મોબાઇલ નંબર તપાસી રહ્યા છીએ…', 'checking');

        try {
            const response = await fetch(url, {
                headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                signal: request.signal,
            });
            if (!response.ok) throw new Error('Duplicate check failed');
            const result = await response.json();

            if (result.duplicate) {
                const match = result.matches[0];
                const blocked = result.policy === 'reject';
                duplicateBlocked = blocked;
                mobile.setCustomValidity(blocked ? 'આ મોબાઇલ નંબર પહેલેથી નોંધાયેલ છે.' : '');
                showFeedback(`${match.name} પહેલેથી ${match.mobile} નંબર વાપરે છે.${blocked ? ' હાલનો ગ્રાહક પસંદ કરો અથવા બીજો નંબર દાખલ કરો.' : ''}`, blocked ? 'duplicate' : 'warning');
            } else {
                duplicateBlocked = false;
                mobile.setCustomValidity('');
                showFeedback('મોબાઇલ નંબર ઉપલબ્ધ છે.', 'available');
            }
        } catch (error) {
            if (error.name !== 'AbortError') {
                duplicateBlocked = false;
                mobile.setCustomValidity('');
                showFeedback('સાચવતી વખતે મોબાઇલ નંબર ફરી તપાસવામાં આવશે.', 'warning');
            }
        }
    };

    [nameEn, nameGu].forEach((field) => field.addEventListener('input', () => {
        nameEn.setCustomValidity('');
    }));

    mobile.addEventListener('input', () => {
        window.clearTimeout(timer);
        duplicateBlocked = false;
        mobile.setCustomValidity('');
        showFeedback();
        timer = window.setTimeout(checkDuplicate, 450);
    });
    mobile.addEventListener('blur', () => {
        window.clearTimeout(timer);
        checkDuplicate();
    });
    customerForm.addEventListener('submit', (event) => {
        const namesValid = validateNames();
        const mobileValid = validateMobile();
        if (namesValid && mobileValid) return;

        event.preventDefault();
        const invalidField = namesValid ? mobile : nameEn;
        invalidField.focus();
        invalidField.reportValidity();
    });
}
