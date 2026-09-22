/* ------------------------------------------------ */
/* SUBMIT ANSWER/FORM VIA AJAX
--------------------------------------------------- */
document.addEventListener('DOMContentLoaded', () => {

    const form = document.querySelector('#quiz-form');

    if (!form) { return; }

    form.addEventListener('submit', async (event) => {

        // PROGRESSIVE ENHANCEMENT:
        // WITHOUT JS THE BROWSER PERFORMS THE NORMAL POST
        event.preventDefault();
        const submitButton = form.querySelector('button[type="submit"]');
        submitButton.disabled = true;

        if (window.quizTimer) {
          window.quizTimer.stop(); // STOP THE TIMER
        }

        try {

            const formData = new FormData(form);
            formData.append('timebonus', quizTimer.remaining);

            const response = await fetch(window.location.href, {
                method: 'POST',
                body: formData,
                headers: {
                    'Accept': 'application/json'
                }
            });

            if (!response.ok) {
                throw new Error(`HTTP ${response.status}`);
            }
            const data = await response.json();
            if (!data.success) {
                throw new Error(data.error || 'Could not save answer.');
            }

            if (data.debugResponse) {
                console.log('Response:', data.debugResponse);
            }

            //console.log(data);
            const options = form.querySelectorAll('.quiz-option');
            options.forEach(label => {
                const input = label.querySelector('input[name="answer"]');
                if (!input) {
                    return;
                }
                if (data.options[input.value]) {
                    label.classList.add('y');
                } else {
                    label.classList.add('n');
                }
                if (input.value === String(data.answer)) {
                    label.classList.add('selected');
                    input.checked = true;
                    input.id = 'check';
                }
                input.disabled = true;
            });

            const nextButton = form.querySelector('.button.next');

            if (nextButton && !form.closest('main.solo')) {
              const nextLink = document.createElement('a');
              nextLink.className = data.factsheet
                  ? 'button next text factsheet'
                  : 'button next text';
              nextLink.href = data.factsheet
                  ? data.factsheetUrl
                  : data.nextUrl;
              nextLink.textContent = data.factsheet
                  ? 'Mehr erfahren!'
                  : 'Nächste Frage →';
              nextButton.replaceWith(nextLink);
            }
            if (nextButton && form.closest('main.solo')) {
              const nextLink = document.createElement('a');
              nextLink.className = "button nonext";
              nextLink.href = "/another/question";
              nextLink.textContent = "Neue Frage!";
              nextButton.replaceWith(nextLink);
            }

            document.body.classList.add('done');
            document.body.classList.add(data.correct ? 'y' : 'n');

            form.classList.add('answered');

            const check = document.getElementById('check');
            if (check) {
                check.scrollIntoView({
                    behavior: 'smooth',
                    block: 'center'
                });
            }

        } catch (error) {

            //console.error(error);
            // JS ENHANCEMENT FAILED:
            // FALL BACK TO NORMAL FOR SUBMISSION
            form.submit();
        }
    });
});
/* ------------------------------------------------ */
/* SUBMIT FORM WITHOUT SUBMIT BUTTON
--------------------------------------------------- */
document.addEventListener('DOMContentLoaded', () => {

  document.querySelectorAll('#quiz-form input[name="answer"]').forEach(input => {
      input.addEventListener('change', function () {
          this.form.requestSubmit();
      });
  });

});
/* ------------------------------------------------ */
