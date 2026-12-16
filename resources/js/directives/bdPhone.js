/**
 * v-bd-phone: Bangladesh mobile number input. Keeps digits only (11 at most; no maxlength, so a pasted +880… number fits), opens the
 * numeric keypad and shows the 01XXXXXXXXX placeholder. Pair it with bdPhoneError() before saving;
 * the server checks the same rule (App\Rules\BdMobile).
 */
const clean = (value) => {
    const digits = String(value || '').replace(/\D/g, '');
    return (digits.startsWith('880') ? digits.slice(2) : digits).slice(0, 11); // pasted +880… loses its 88
};

export default {
    bind(el) {
        el.setAttribute('inputmode', 'numeric');
        el.setAttribute('autocomplete', 'off');
        if (!el.getAttribute('placeholder')) el.setAttribute('placeholder', '01XXXXXXXXX');
        el._bdPhone = () => {
            const digits = clean(el.value);
            if (digits !== el.value) {
                el.value = digits;
                el.dispatchEvent(new Event('input')); // lets v-model pick up the cleaned value
            }
        };
        el.addEventListener('input', el._bdPhone);
    },
    unbind(el) {
        el.removeEventListener('input', el._bdPhone);
    },
};
