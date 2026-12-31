document.addEventListener('DOMContentLoaded', function () {
    const navigation = document.querySelector('.main-navigation');
    const navigationLinks = document.querySelector('.navigation-links');

    if (!navigation || !navigationLinks) {
        return;
    }

    // Create mobile navigation button.
    const menuButton = document.createElement('button');

    menuButton.type = 'button';
    menuButton.className = 'mobile-menu-button';
    menuButton.setAttribute('aria-label', 'Open navigation menu');
    menuButton.setAttribute('aria-expanded', 'false');
    menuButton.textContent = '☰';

    navigation.appendChild(menuButton);

    // Open and close navigation.
    menuButton.addEventListener('click', function () {
        const isOpen = navigation.classList.toggle('nav-open');

        menuButton.textContent = isOpen ? '✕' : '☰';
        menuButton.setAttribute('aria-expanded', String(isOpen));
        menuButton.setAttribute(
            'aria-label',
            isOpen ? 'Close navigation menu' : 'Open navigation menu'
        );
    });

    // Close menu after selecting a page.
    navigationLinks.querySelectorAll('a').forEach(function (link) {
        link.addEventListener('click', function () {
            navigation.classList.remove('nav-open');
            menuButton.textContent = '☰';
            menuButton.setAttribute('aria-expanded', 'false');
        });
    });

    // Close menu when clicking outside the navigation.
    document.addEventListener('click', function (event) {
        if (!navigation.contains(event.target)) {
            navigation.classList.remove('nav-open');
            menuButton.textContent = '☰';
            menuButton.setAttribute('aria-expanded', 'false');
        }
    });
});
