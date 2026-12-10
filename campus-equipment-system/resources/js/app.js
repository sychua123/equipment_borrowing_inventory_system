import './bootstrap';

import Alpine from 'alpinejs';

window.Alpine = Alpine;

window.formatMalaysianPhone = function (value) {
    let digits = (value || '').replace(/\D/g, '');
    if (!digits) return '';

    const isElevenDigits = /^01[15]/.test(digits);
    digits = digits.slice(0, isElevenDigits ? 11 : 10);

    if (digits.length <= 3) {
        return digits;
    }

    const prefix = digits.slice(0, 3);
    const rest = digits.slice(3);

    if (isElevenDigits) {
        return rest.length > 4
            ? `${prefix}-${rest.slice(0, 4)} ${rest.slice(4)}`
            : `${prefix}-${rest}`;
    }

    return rest.length > 3
        ? `${prefix}-${rest.slice(0, 3)} ${rest.slice(3)}`
        : `${prefix}-${rest}`;
};

Alpine.start();
