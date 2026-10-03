document.addEventListener('DOMContentLoaded', function () {
    const form = document.getElementById('shelterForm');

    const fields = {
        name: { input: document.getElementById('name'), error: 'Shelter name cannot be empty.' },
        address: { input: document.getElementById('address'), error: 'Address is required.' },
        contact: { input: document.getElementById('contact'), error: 'Enter a valid phone number.' },
        operatingTime: { input: document.getElementById('operatingTime'), error: 'Operating time is required.' }
    };

    function setError(input, isValid) {
        const target = input.classList.contains('border-start-0') ? input : input;

        if (isValid) {
            target.classList.remove('is-invalid');
            target.classList.add('is-valid');
        } else {
            target.classList.remove('is-valid');
            target.classList.add('is-invalid');
        }
        const iconSpan = input.previousElementSibling;

        if (iconSpan && iconSpan.classList.contains('input-group-text')) {
            
            iconSpan.style.borderColor = ""; 

            if (isValid) {
                iconSpan.classList.remove('border-danger', 'text-danger');
                iconSpan.classList.add('border-success', 'text-success');
            } else {
                iconSpan.classList.remove('border-success', 'text-success');
                iconSpan.classList.add('border-danger', 'text-danger'); 
            }
        }
    }

    function validateInput(fieldKey) {
        const field = fields[fieldKey];
        if (!field.input) return true;

        const value = field.input.value.trim();
        let isValid = true;

        if (fieldKey === 'contact') {
            const phoneRegex = /^[0-9\-\s]{9,15}$/;
            isValid = phoneRegex.test(value);
        } else {
            isValid = value !== '';
        }

        setError(field.input, isValid);
        return isValid;
    }

    Object.keys(fields).forEach(key => {
        if (fields[key].input) {
            fields[key].input.addEventListener('input', () => validateInput(key));
            fields[key].input.addEventListener('blur', () => validateInput(key));
        }
    });

    if (form) {
        form.addEventListener('submit', function (event) {
            let isFormValid = true;

            Object.keys(fields).forEach(key => {
                if (!validateInput(key)) {
                    isFormValid = false;
                }
            });

            if (!isFormValid) {
                event.preventDefault();
                event.stopPropagation();
            }
        });
    }
});