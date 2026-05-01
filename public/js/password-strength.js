/**
 * Password strength meter + rule checklist (binds one input to a [data-pw-prefix] block).
 */
(function () {
    'use strict';

    var LEVEL_LABELS = ['Empty', 'Weak', 'Medium', 'Strong', 'Very Strong', 'Super Strong'];

    function evaluatePassword(pw) {
        return {
            minLength: pw.length >= 6,
            lowercase: /[a-z]/.test(pw),
            uppercase: /[A-Z]/.test(pw),
            numbers: /[0-9]/.test(pw),
            specialCharacters: /[^A-Za-z0-9]/.test(pw),
        };
    }

    function ruleMet(evaluation, rule) {
        switch (rule) {
            case 'min-length':
                return evaluation.minLength;
            case 'lowercase':
                return evaluation.lowercase;
            case 'uppercase':
                return evaluation.uppercase;
            case 'numbers':
                return evaluation.numbers;
            case 'special-characters':
                return evaluation.specialCharacters;
            default:
                return false;
        }
    }

    function strengthIndex(pw, evaluation) {
        if (!pw.length) {
            return 0;
        }

        var met = [
            evaluation.minLength,
            evaluation.lowercase,
            evaluation.uppercase,
            evaluation.numbers,
            evaluation.specialCharacters,
        ].filter(Boolean).length;

        if (met <= 2) {
            return 1;
        }
        if (met === 3) {
            return 2;
        }
        if (met === 4) {
            return 3;
        }
        if (met === 5 && pw.length < 10) {
            return 4;
        }

        return 5;
    }

    function fillSegments(bar, index) {
        var segments = bar.querySelectorAll('.pw-strength-segment');
        for (var i = 0; i < segments.length; i++) {
            segments[i].classList.toggle('is-filled', i < index);
        }
    }

    /**
     * @param {string} inputSelector CSS selector for the password input
     * @param {string} prefix Must match data-pw-prefix on the hints block
     */
    function initPasswordStrength(inputSelector, prefix) {
        var input = document.querySelector(inputSelector);
        var root = document.querySelector('[data-pw-prefix="' + prefix + '"]');
        if (!input || !root) {
            return;
        }

        var bar = root.querySelector('[data-pw-strength-bar]');
        var levelEl = document.getElementById(prefix + '-pw-level');
        var ruleEls = root.querySelectorAll('.pw-rule');

        function update() {
            var pw = input.value;
            var ev = evaluatePassword(pw);
            var idx = strengthIndex(pw, ev);

            if (levelEl) {
                levelEl.textContent = LEVEL_LABELS[idx] || LEVEL_LABELS[0];
            }

            if (bar) {
                var fillCount = idx === 0 ? 0 : Math.min(idx, 5);
                fillSegments(bar, fillCount);
            }

            ruleEls.forEach(function (li) {
                var key = li.getAttribute('data-rule');
                var ok = key && ruleMet(ev, key);
                li.classList.toggle('is-met', !!ok);
            });
        }

        input.addEventListener('input', update);
        input.addEventListener('change', update);
        update();
    }

    window.initPasswordStrength = initPasswordStrength;
})();
