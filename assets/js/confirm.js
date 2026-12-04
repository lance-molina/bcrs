// Asks "Are you sure?" before a form marked with data-confirm is sent.
// The form itself is unchanged: after "Yes" it is submitted as normal, so the server checks stay the same.
// Without JavaScript the form just submits.
(function () {
    var dialog, titleEl, textEl, yesBtn, noBtn, pending = null, opener = null;

    function build() {
        dialog = document.createElement('dialog');
        dialog.className = 'confirm-dialog';
        dialog.setAttribute('aria-labelledby', 'confirm-title');
        dialog.setAttribute('aria-describedby', 'confirm-text');
        dialog.innerHTML =
            '<h2 id="confirm-title"></h2>' +
            '<p id="confirm-text"></p>' +
            '<div class="confirm-actions">' +
            '<button type="button" class="btn btn-secondary" data-no>Go back</button>' +
            '<button type="button" class="btn" data-yes></button>' +
            '</div>';
        document.body.appendChild(dialog);
        titleEl = dialog.querySelector('#confirm-title');
        textEl = dialog.querySelector('#confirm-text');
        yesBtn = dialog.querySelector('[data-yes]');
        noBtn = dialog.querySelector('[data-no]');

        noBtn.addEventListener('click', function () { dialog.close(); });
        yesBtn.addEventListener('click', function () {
            var form = pending;
            pending = null;
            dialog.close('yes');
            form.dataset.confirmed = '1';
            form.requestSubmit();
        });
        // Clicking the dim area outside the box also goes back
        dialog.addEventListener('click', function (e) { if (e.target === dialog) { dialog.close(); } });
        // Back to the button that was pressed (Escape also closes the box)
        dialog.addEventListener('close', function () { pending = null; if (opener) { opener.focus(); } });
    }

    document.addEventListener('submit', function (e) {
        var form = e.target;
        if (!form.matches || !form.matches('form[data-confirm]') || form.dataset.confirmed) { return; }
        if (typeof HTMLDialogElement === 'undefined') { return; }   // very old browser: just submit
        e.preventDefault();
        if (!dialog) { build(); }
        pending = form;
        opener = e.submitter || document.activeElement;
        titleEl.textContent = form.dataset.confirmTitle || 'Are you sure?';
        textEl.textContent = form.dataset.confirm;
        yesBtn.textContent = form.dataset.confirmYes || 'Yes';
        yesBtn.className = 'btn ' + (form.dataset.confirmTone === 'danger' ? 'btn-danger' : '');
        dialog.showModal();
        noBtn.focus();   // the safe choice has the focus, so Enter never confirms by accident
    });
})();
