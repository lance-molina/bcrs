// Live password help on the Register page: a checklist of the three rules, a strength bar
// and a "passwords match" line. The server checks the same rules again (password_problem()
// in includes/functions.php), so this script only helps; it does not decide anything.
// Without JavaScript the page keeps its plain hint line and the server shows the error.
(function () {
    var password = document.getElementById('password');
    var confirm = document.getElementById('password_confirm');
    var live = document.getElementById('pw_live');
    var hint = document.getElementById('pw_hint');
    var meter = document.getElementById('pw_meter');
    var strength = document.getElementById('pw_strength');
    var matchLine = document.getElementById('pw_match');
    if (!password || !confirm || !live || !meter || !strength || !matchLine) {
        return;
    }

    // The checklist replaces the plain hint line
    live.hidden = false;
    hint.hidden = true;

    var rules = {
        length: function (v) { return v.length >= 8; },
        upper:  function (v) { return /\p{Lu}/u.test(v); },
        lower:  function (v) { return /\p{Ll}/u.test(v); }
    };
    var items = {};
    live.querySelectorAll('[data-rule]').forEach(function (li) {
        items[li.getAttribute('data-rule')] = li;
    });

    // Strength: 1 Weak (a rule is missing), then 2 Fair, 3 Good, 4 Strong once all three
    // rules pass. Extra points for a digit, a symbol and 12 or more characters.
    var names = ['', 'Weak', 'Fair', 'Good', 'Strong'];

    function update() {
        var v = password.value;
        var allPass = true;

        Object.keys(rules).forEach(function (key) {
            var ok = rules[key](v);
            allPass = allPass && ok;
            items[key].setAttribute('data-state', v === '' ? 'idle' : (ok ? 'ok' : 'bad'));
        });

        var level = 0;
        if (v !== '') {
            level = 1;
            if (allPass) {
                var extra = (/\d/.test(v) ? 1 : 0)
                          + (/[^\p{L}\d]/u.test(v) ? 1 : 0)
                          + (v.length >= 12 ? 1 : 0);
                level = 2 + Math.min(extra, 2);
            }
        }
        meter.setAttribute('data-level', String(level));
        strength.setAttribute('data-level', String(level));
        strength.textContent = level === 0 ? 'Strength: type a password' : 'Strength: ' + names[level];

        // "Passwords match" only after something is typed in the second box
        var c = confirm.value;
        if (c === '') {
            matchLine.hidden = true;
        } else {
            var same = c === v;
            matchLine.hidden = false;
            matchLine.setAttribute('data-state', same ? 'ok' : 'bad');
            matchLine.textContent = same ? 'Passwords match' : 'Passwords do not match yet';
        }
    }

    password.addEventListener('input', update);
    confirm.addEventListener('input', update);
    update();   // also covers a value filled in by the browser
})();
