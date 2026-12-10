/* ------------------------------------------------ */
/* ENHANCE THE DEFAULT 'required' WARNING 
--------------------------------------------------- */
const form = document.getElementById('quiz-form');

if (form) { /* -------------------------------- */
const fieldset = form.querySelector('fieldset');
const radios = form.querySelectorAll('input[name="answer"]');

// CREATE INLINE ERROR MESSAGE
const error = document.createElement('p');
error.className = 'quiz-error';
error.textContent = 'Bitte wähle eine Antwort.';
error.hidden = true;

fieldset.appendChild(error);

form.addEventListener('invalid', (event) => {
    if (event.target.name !== 'answer') {
        return;
    }
    fieldset.classList.add('is-invalid');
    error.hidden = false;
    // TRY TO MOVE FOCUS AWAY FROM THE RADIO
    setTimeout(() => {
        fieldset.tabIndex = -1;
        fieldset.focus();
    }, 0);

}, true);

radios.forEach(radio => {
    radio.addEventListener('change', () => {
        fieldset.classList.remove('is-invalid');
        error.hidden = true;
    });
});
} /* ------------------------------------------- */
