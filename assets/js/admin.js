// ============================================================================
// MUPOK BELI: SARAWAK TRADITIONAL CRAFTS
// TMN3223 Web Application Development - Final Assessment
// Module Owner: Member 7 (Mohamad Haziq Iman Bin Rosli - 105015) - Admin Panel
// Purpose: Lightweight admin UI helpers (confirmations, slug preview, counters)
// ============================================================================

(function () {
    'use strict';

    // Turns text into a slug: lowercase, dashes instead of spaces.
    function slugify(value) {
        return value
            .toLowerCase()
            .trim()
            .replace(/[^a-z0-9]+/g, '-')
            .replace(/^-+|-+$/g, '')
            .slice(0, 90);
    }

    // Forms with data-confirm ask 'Are you sure?' before they submit.
    function initConfirmForms() {
        document.addEventListener('submit', function (event) {
            const form = event.target;
            if (!(form instanceof HTMLFormElement)) {
                return;
            }
            const message = form.getAttribute('data-confirm');
            if (message && !window.confirm(message)) {
                event.preventDefault();
            }
        });
    }

    // Fills the slug from the name while typing, until the user types their own slug.
    function initCategorySlugHelper() {
        const nameInput = document.getElementById('category_name');
        const slugInput = document.getElementById('category_slug');
        if (!nameInput || !slugInput) {
            return;
        }

        let manuallyEdited = slugInput.value.trim() !== '';

        slugInput.addEventListener('input', function () {
            manuallyEdited = slugInput.value.trim() !== '';
        });

        nameInput.addEventListener('input', function () {
            if (!manuallyEdited) {
                slugInput.value = slugify(nameInput.value);
            }
        });
    }

    // Shows 'typed / max characters' under each limited field.
    function initCharCounters() {
        const fields = document.querySelectorAll('input[maxlength], textarea[maxlength]');
        fields.forEach(function (field) {
            const max = parseInt(field.getAttribute('maxlength') || '0', 10);
            if (!max || max <= 0) {
                return;
            }

            const counter = document.createElement('small');
            counter.className = 'char-counter';
            counter.style.display = 'block';
            counter.style.marginTop = '4px';

            const updateCount = function () {
                counter.textContent = field.value.length + ' / ' + max + ' characters';
            };

            updateCount();
            field.insertAdjacentElement('afterend', counter);
            field.addEventListener('input', updateCount);
        });
    }

    // Start all helpers when the page is ready.
    document.addEventListener('DOMContentLoaded', function () {
        initConfirmForms();
        initCategorySlugHelper();
        initCharCounters();
    });
})();