'use strict';
 
const form = document.getElementById('loginForm');
const username = document.getElementById('username');
const password = document.getElementById('password');
const toggle = document.getElementById('togglePassword');
const capsWarning = document.getElementById('capsWarning');
const submitButton = document.getElementById('submitButton');
const submitText = document.getElementById('submitText');
const clock = document.getElementById('clock');
 
let submitting = false;
 
function setPasswordVisible(visible) {
    password.type = visible ? 'text' : 'password';
    toggle.setAttribute('aria-pressed', String(visible));
    toggle.setAttribute('aria-label', visible ? 'Hide password' : 'Show password');
}
 
function resetLoading() {
    submitting = false;
    submitButton.disabled = false;
    submitButton.classList.remove('loading');
    submitText.textContent = 'Sign in';
    form.removeAttribute('aria-busy');
}
 
// Show / hide password (button only appears when JavaScript works)
toggle.hidden = false;
toggle.addEventListener('click', () => {
    setPasswordVisible(password.type === 'password');
});
 
// Caps Lock warning
function checkCapsLock(event) {
    if (typeof event.getModifierState !== 'function') return;
    capsWarning.textContent = event.getModifierState('CapsLock') ? 'Caps Lock is on.' : '';
}
password.addEventListener('keydown', checkCapsLock);
password.addEventListener('keyup', checkCapsLock);
password.addEventListener('blur', () => { capsWarning.textContent = ''; });
 
// Loading state and double-submit protection.
// The browser runs its "required" checks before this event fires.
form.addEventListener('submit', (event) => {
    if (submitting) {
        event.preventDefault();
        return;
    }
    submitting = true;
    setPasswordVisible(false);
    submitButton.disabled = true;
    submitButton.classList.add('loading');
    submitText.textContent = 'Signing in…';
    form.setAttribute('aria-busy', 'true');
});
 
form.addEventListener('reset', () => {
    setPasswordVisible(false);
    capsWarning.textContent = '';
});
 
// Restore a clean state when leaving or returning with the Back button
window.addEventListener('pagehide', () => setPasswordVisible(false));
window.addEventListener('pageshow', (event) => {
    if (event.persisted) {
        password.value = '';
        setPasswordVisible(false);
        resetLoading();
    }
});
 
// Autofocus on mouse/trackpad devices only, so phones don't open the keyboard
if (window.matchMedia('(pointer: fine)').matches) {
    const failed = form.dataset.error === '1' && username.value !== '';
    (failed ? password : username).focus();
}
 
// Device time, shown in Ethiopian time zone
const formatter = new Intl.DateTimeFormat('en-GB', {
    weekday: 'long', day: 'numeric', month: 'long',
    hour: '2-digit', minute: '2-digit', hour12: true,
    timeZone: 'Africa/Addis_Ababa'
});
 
function updateClock() {
    clock.textContent = formatter.format(new Date()) + ' (EAT)';
}
updateClock();
clock.hidden = false;
setInterval(updateClock, 1000);
 