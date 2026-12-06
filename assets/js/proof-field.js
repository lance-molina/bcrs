// assets/js/proof-field.js
// Checks the chosen proof file in the browser (type and 2 MB) before the form is sent.
// The server checks again, so this is only a help for the person.
(function () {
    var input = document.getElementById('proof');
    if (!input) { return; }

    var allowed = ['image/jpeg', 'image/png', 'application/pdf'];
    var note = document.createElement('span');
    note.className = 'field-error';
    note.setAttribute('role', 'alert');
    note.hidden = true;
    input.insertAdjacentElement('afterend', note);

    input.addEventListener('change', function () {
        var file = input.files[0];
        var message = '';
        if (file && allowed.indexOf(file.type) < 0) {
            message = 'Only JPG, PNG or PDF files are allowed.';
        } else if (file && file.size > 2097152) {
            message = 'The file is too big. The most allowed is 2 MB.';
        }
        note.textContent = message;
        note.hidden = message === '';
        if (message) { input.value = ''; }
    });
})();
