// Adds a "Show password" eye button inside every .password-field.
// Without JavaScript the field simply stays hidden-text, so nothing breaks.
document.querySelectorAll('.password-field').forEach(function (box) {
    var input = box.querySelector('input');
    var button = document.createElement('button');
    button.type = 'button';
    button.className = 'password-toggle';
    button.setAttribute('aria-label', 'Show password');
    button.setAttribute('aria-pressed', 'false');
    button.innerHTML = '<i class="fa-solid fa-eye" aria-hidden="true"></i>';
    box.appendChild(button);

    button.addEventListener('click', function () {
        var show = input.type === 'password';
        input.type = show ? 'text' : 'password';
        button.setAttribute('aria-pressed', show ? 'true' : 'false');
        button.setAttribute('aria-label', show ? 'Hide password' : 'Show password');
        button.firstChild.className = 'fa-solid ' + (show ? 'fa-eye-slash' : 'fa-eye');
        input.focus();
    });
});
