const validationControls = 'input:not([type="hidden"]), select, textarea';

const isValidationControl = (element) => element instanceof HTMLElement
    && element.matches(validationControls)
    && !element.disabled;

const gujaratiValidationMessage = (field) => {
    const validity = field.validity;

    if (validity.valueMissing) {
        if (field.type === 'checkbox' || field.type === 'radio') {
            return 'કૃપા કરીને આ વિકલ્પ પસંદ કરો.';
        }
        if (field instanceof HTMLSelectElement) {
            return 'કૃપા કરીને એક વિકલ્પ પસંદ કરો.';
        }

        return 'કૃપા કરીને આ જરૂરી માહિતી ભરો.';
    }
    if (validity.typeMismatch) {
        if (field.type === 'email') return 'કૃપા કરીને માન્ય ઇમેઇલ સરનામું દાખલ કરો.';
        if (field.type === 'url') return 'કૃપા કરીને માન્ય વેબ સરનામું દાખલ કરો.';

        return 'કૃપા કરીને માહિતી યોગ્ય સ્વરૂપમાં દાખલ કરો.';
    }
    if (validity.patternMismatch) return 'કૃપા કરીને માંગેલા સ્વરૂપમાં માહિતી દાખલ કરો.';
    if (validity.tooShort) return `કૃપા કરીને ઓછામાં ઓછા ${field.minLength} અક્ષરો દાખલ કરો.`;
    if (validity.tooLong) return `કૃપા કરીને વધુમાં વધુ ${field.maxLength} અક્ષરો દાખલ કરો.`;
    if (validity.rangeUnderflow) return `કૃપા કરીને ${field.min} કે તેથી મોટું મૂલ્ય દાખલ કરો.`;
    if (validity.rangeOverflow) return `કૃપા કરીને ${field.max} કે તેથી નાનું મૂલ્ય દાખલ કરો.`;
    if (validity.stepMismatch) return 'કૃપા કરીને માન્ય મૂલ્ય દાખલ કરો.';
    if (validity.badInput) return 'કૃપા કરીને માન્ય આંકડો દાખલ કરો.';

    return 'કૃપા કરીને આ માહિતી તપાસો.';
};

document.addEventListener('invalid', (event) => {
    const field = event.target;
    if (!isValidationControl(field) || field.validity.customError) return;
    field.setCustomValidity(gujaratiValidationMessage(field));
}, true);

['input', 'change'].forEach((eventName) => document.addEventListener(eventName, (event) => {
    const field = event.target;
    if (isValidationControl(field)) field.setCustomValidity('');
}, true));
