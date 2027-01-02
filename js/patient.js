document.addEventListener('DOMContentLoaded', () => {
    'use strict';
 
    const make = (tag, className, text) => {
        const element = document.createElement(tag);
        element.className = className;
        element.textContent = text;
        return element;
    };
 
    // Navigation: highlight the current page and run the mobile menu
    const nav = document.querySelector('.main-navigation');
    const links = document.querySelector('.navigation-links');
 
    if (nav && links) {
        links.querySelectorAll('a').forEach((link) => {
            if (link.pathname === location.pathname) link.setAttribute('aria-current', 'page');
        });
 
        const button = make('button', 'mobile-menu-button', '☰');
        button.type = 'button';
        nav.appendChild(button);
 
        const setMenu = (open) => {
            nav.classList.toggle('nav-open', open);
            button.textContent = open ? '✕' : '☰';
            button.setAttribute('aria-expanded', String(open));
            button.setAttribute('aria-label', open ? 'Close navigation menu' : 'Open navigation menu');
        };
        setMenu(false);
 
        button.addEventListener('click', () => setMenu(!nav.classList.contains('nav-open')));
        document.addEventListener('click', (event) => {
            if (!nav.contains(event.target)) setMenu(false);
        });
        document.addEventListener('keydown', (event) => {
            if (event.key === 'Escape' && nav.classList.contains('nav-open')) {
                setMenu(false);
                button.focus();
            }
        });
    }
 
    // Greeting based on Ethiopian time
    const heading = document.querySelector('.welcome-content h2');
    if (heading) {
        const hour = Number(new Intl.DateTimeFormat('en-GB', {
            hour: '2-digit', hourCycle: 'h23', timeZone: 'Africa/Addis_Ababa'
        }).format(new Date()));
        const greeting = hour < 12 ? 'Good morning' : hour < 18 ? 'Good afternoon' : 'Good evening';
        heading.textContent = heading.textContent.replace('Welcome back', greeting);
    }
 
    // "In 3 days" note on the upcoming appointment
    const details = document.querySelector('.upcoming-card .appointment-details');
    if (details) {
        const months = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
        const [day, month, year] = details.querySelector('strong').textContent.trim().split(' ');
        const today = new Intl.DateTimeFormat('en-CA', {
            year: 'numeric', month: '2-digit', day: '2-digit', timeZone: 'Africa/Addis_Ababa'
        }).format(new Date());
        const days = Math.round((Date.UTC(year, months.indexOf(month), day) - Date.parse(today)) / 86400000);
 
        if (days >= 0) {
            const text = days === 0 ? 'Your visit is today' : days === 1 ? 'Your visit is tomorrow' : `Your visit is in ${days} days`;
            details.before(make('p', 'visit-countdown', text));
        }
    }
 
    // Queue: gap to the serving number, and a manual refresh
    const queueCard = document.querySelector('.queue-card');
    if (queueCard) {
        const mine = queueCard.querySelector('.queue-number-box strong');
        const values = queueCard.querySelectorAll('.queue-information strong');
 
        if (mine && values.length === 2 && values[1].textContent.trim().toUpperCase() === 'WAITING') {
            const gap = parseInt(mine.textContent.replace('#', ''), 10) - parseInt(values[0].textContent.trim().replace('#', ''), 10);
            if (gap > 0) {
                const text = gap === 1 ? 'Your number is next. Please stay nearby.' : `Your number is ${gap} after the one being served.`;
                queueCard.querySelector('.queue-information').after(make('p', 'queue-note', text));
            }
        }
 
        // Manual on purpose: automatic reloads would stop the 15-minute inactivity logout
        const refresh = make('button', 'chip refresh-button', 'Refresh queue');
        refresh.type = 'button';
        refresh.addEventListener('click', () => location.reload());
        queueCard.appendChild(refresh);
    }
 
    // Recent appointments: labels for phones and status filters
    const table = document.querySelector('.recent-card .patient-table');
    if (table) {
        const headings = [...table.querySelectorAll('th')].map((th) => th.textContent.trim());
        const rows = [...table.querySelectorAll('tbody tr')];
        rows.forEach((row) => [...row.cells].forEach((cell, i) => { cell.dataset.label = headings[i]; }));
 
        const status = (row) => row.querySelector('.status-badge').textContent.trim();
        const options = ['All', ...new Set(rows.map(status))];
 
        if (options.length > 2) {
            const chips = make('div', 'chips', '');
            chips.setAttribute('role', 'group');
            chips.setAttribute('aria-label', 'Filter recent appointments by status');
 
            options.forEach((option) => {
                const chip = make('button', 'chip', option.charAt(0) + option.slice(1).toLowerCase());
                chip.type = 'button';
                chip.setAttribute('aria-pressed', String(option === 'All'));
                chip.addEventListener('click', () => {
                    chips.querySelectorAll('.chip').forEach((c) => c.setAttribute('aria-pressed', String(c === chip)));
                    rows.forEach((row) => { row.hidden = option !== 'All' && status(row) !== option; });
                });
                chips.appendChild(chip);
            });
            table.parentElement.before(chips);
        }
    }
});
 