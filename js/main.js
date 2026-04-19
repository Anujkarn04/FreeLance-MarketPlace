// ============================================
//  main.js — FreelanceHub Client-Side JS
//  Handles: form validation, navbar mobile,
//  dropdown, char counts, live search
// ============================================

'use strict';

/* ---- MOBILE NAV ---- */
const hamburger = document.getElementById('hamburger');
const mobileNav = document.getElementById('mobileNav');
if (hamburger && mobileNav) {
    hamburger.addEventListener('click', () => {
        mobileNav.classList.toggle('open');
        hamburger.classList.toggle('active');
    });
}

/* ---- CLOSE DROPDOWN ON OUTSIDE CLICK ---- */
document.addEventListener('click', (e) => {
    if (!e.target.closest('.dropdown')) {
        document.querySelectorAll('.dropdown-menu').forEach(m => m.style.display = '');
    }
});

/* ============================================
   FORM VALIDATION ENGINE
   Attach data-validate="rules" to form elements
   Rules: required | minlength:N | maxlength:N | email | match:id | min:N
   ============================================ */

/**
 * Validate a single field; returns error string or ''
 */
function validateField(input) {
    const rules = (input.dataset.validate || '').split('|');
    const val   = input.value.trim();
    const label = input.dataset.label || input.name || 'Field';

    for (const rule of rules) {
        const [name, param] = rule.split(':');
        switch (name.trim()) {
            case 'required':
                if (!val) return `${label} is required.`;
                break;
            case 'email':
                if (val && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(val))
                    return 'Please enter a valid email address.';
                break;
            case 'minlength':
                if (val && val.length < parseInt(param))
                    return `${label} must be at least ${param} characters.`;
                break;
            case 'maxlength':
                if (val.length > parseInt(param))
                    return `${label} must not exceed ${param} characters.`;
                break;
            case 'min':
                if (val && parseFloat(val) < parseFloat(param))
                    return `${label} must be at least ${param}.`;
                break;
            case 'match':
                const target = document.getElementById(param);
                if (target && val && val !== target.value.trim())
                    return 'Passwords do not match.';
                break;
            case 'username':
                if (val && !/^[a-zA-Z0-9_]{3,30}$/.test(val))
                    return 'Username: 3–30 chars, letters, numbers & underscores only.';
                break;
        }
    }
    return '';
}

/**
 * Show / clear error for a field
 */
function showError(input, msg) {
    input.classList.remove('is-valid', 'is-invalid');
    let errEl = input.nextElementSibling;
    if (!errEl || !errEl.classList.contains('field-error')) {
        errEl = document.createElement('span');
        errEl.className = 'field-error';
        input.parentNode.insertBefore(errEl, input.nextSibling);
    }
    if (msg) {
        errEl.textContent = msg;
        input.classList.add('is-invalid');
    } else {
        errEl.textContent = '';
        if (input.value.trim()) input.classList.add('is-valid');
    }
}

/**
 * Validate entire form; returns true if valid
 */
function validateForm(form) {
    const inputs = form.querySelectorAll('[data-validate]');
    let valid = true;
    inputs.forEach(input => {
        const msg = validateField(input);
        showError(input, msg);
        if (msg) { valid = false; if (valid === false) input.focus(); }
    });
    return valid;
}

// Attach inline real-time validation
document.querySelectorAll('[data-validate]').forEach(input => {
    input.addEventListener('blur', () => {
        const msg = validateField(input);
        showError(input, msg);
    });
    input.addEventListener('input', () => {
        // Clear error on typing
        const errEl = input.nextElementSibling;
        if (errEl && errEl.classList.contains('field-error') && errEl.textContent) {
            showError(input, '');
        }
    });
});

// Hook all validated forms
document.querySelectorAll('form[data-form]').forEach(form => {
    form.addEventListener('submit', (e) => {
        if (!validateForm(form)) {
            e.preventDefault();
            // Scroll to first error
            const first = form.querySelector('.is-invalid');
            if (first) first.scrollIntoView({ behavior: 'smooth', block: 'center' });
        }
    });
});

/* ---- CHAR COUNTER ---- */
document.querySelectorAll('[data-maxchars]').forEach(el => {
    const max = parseInt(el.dataset.maxchars);
    const counter = document.createElement('span');
    counter.className = 'form-hint';
    counter.style.textAlign = 'right';
    counter.style.display = 'block';
    el.parentNode.appendChild(counter);
    const update = () => {
        const left = max - el.value.length;
        counter.textContent = `${el.value.length}/${max} characters`;
        counter.style.color = left < 20 ? '#ef4444' : '';
    };
    el.addEventListener('input', update);
    update();
});

/* ---- FLASH AUTO-HIDE ---- */
document.querySelectorAll('.alert').forEach(alert => {
    setTimeout(() => {
        alert.style.transition = 'opacity .5s ease';
        alert.style.opacity = '0';
        setTimeout(() => alert.remove(), 500);
    }, 4000);
});

/* ---- IMAGE PREVIEW FOR FILE INPUTS ---- */
document.querySelectorAll('input[type="file"][data-preview]').forEach(input => {
    const previewId = input.dataset.preview;
    const preview   = document.getElementById(previewId);
    if (!preview) return;
    input.addEventListener('change', () => {
        const file = input.files[0];
        if (file && file.type.startsWith('image/')) {
            const reader = new FileReader();
            reader.onload = e => {
                preview.src = e.target.result;
                preview.style.display = 'block';
            };
            reader.readAsDataURL(file);
        }
    });
});

/* ---- CONFIRM DIALOGS ---- */
document.querySelectorAll('[data-confirm]').forEach(el => {
    el.addEventListener('click', (e) => {
        if (!confirm(el.dataset.confirm)) e.preventDefault();
    });
});

/* ---- STAR RATING INPUT ---- */
document.querySelectorAll('.star-rating-input').forEach(container => {
    const stars  = container.querySelectorAll('.star-btn');
    const hidden = container.querySelector('input[type="hidden"]');
    stars.forEach((star, i) => {
        star.addEventListener('click', () => {
            if (hidden) hidden.value = i + 1;
            stars.forEach((s, j) => s.classList.toggle('active', j <= i));
        });
        star.addEventListener('mouseover', () => {
            stars.forEach((s, j) => s.classList.toggle('hover', j <= i));
        });
        star.addEventListener('mouseout', () => {
            stars.forEach(s => s.classList.remove('hover'));
        });
    });
});

/* ---- SMOOTH PAGE LOAD ---- */
document.addEventListener('DOMContentLoaded', () => {
    document.body.style.opacity = '0';
    document.body.style.transition = 'opacity .3s ease';
    requestAnimationFrame(() => { document.body.style.opacity = '1'; });
});

/* ---- LIVE SEARCH DEBOUNCE (for services page) ---- */
(function() {
    const searchInput = document.getElementById('liveSearch');
    if (!searchInput) return;
    let timer;
    searchInput.addEventListener('input', () => {
        clearTimeout(timer);
        timer = setTimeout(() => {
            const form = searchInput.closest('form');
            if (form) form.submit();
        }, 600);
    });
})();
