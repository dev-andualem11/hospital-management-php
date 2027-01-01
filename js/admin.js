// Icons
if (window.lucide) lucide.createIcons();
 
// Mobile sidebar
const menu = document.getElementById('menu');
const sidebar = document.getElementById('sidebar');
const setMenu = open => {
    sidebar.classList.toggle('open', open);
    menu.setAttribute('aria-expanded', open);
};
menu.addEventListener('click', e => { e.stopPropagation(); setMenu(!sidebar.classList.contains('open')); });
document.addEventListener('click', e => { if (!sidebar.contains(e.target) || e.target.closest('a')) setMenu(false); });
document.addEventListener('keydown', e => { if (e.key === 'Escape') setMenu(false); });
 
// Table search and status filter
const search = document.getElementById('filter');
const state = document.getElementById('state');
const tableRows = [...document.querySelectorAll('tbody tr')];
const applyFilter = () => tableRows.forEach(row => {
    const status = row.querySelector('.badge')?.textContent;
    row.hidden = !row.textContent.toLowerCase().includes(search.value.toLowerCase())
        || (state.value !== '' && status !== state.value);
});
search.addEventListener('input', applyFilter);
state.addEventListener('change', applyFilter);
 
// Export the visible rows
document.getElementById('export').addEventListener('click', () => {
    const lines = [...document.querySelectorAll('table tr')].filter(r => !r.hidden).map(r =>
        [...r.cells].map(c => {
            let v = c.textContent.trim();
            if (/^[=+\-@]/.test(v)) v = "'" + v; // block spreadsheet formulas
            return '"' + v.replace(/"/g, '""') + '"';
        }).join(','));
    const link = document.createElement('a');
    link.href = URL.createObjectURL(new Blob(['\ufeff' + lines.join('\n')], { type: 'text/csv' }));
    link.download = 'recent-appointments.csv';
    link.click();
    URL.revokeObjectURL(link.href);
});
 
// Dark mode, remembered in this browser
const root = document.documentElement;
try { root.dataset.theme = localStorage.getItem('theme') || 'light'; } catch (e) {}
document.getElementById('theme').addEventListener('click', () => {
    root.dataset.theme = root.dataset.theme === 'dark' ? 'light' : 'dark';
    try { localStorage.setItem('theme', root.dataset.theme); } catch (e) {}
});
 
// Print report and close the profile menu on outside clicks
document.getElementById('print').addEventListener('click', () => window.print());
document.addEventListener('click', e => {
    const account = document.querySelector('.account');
    if (!account.contains(e.target)) account.open = false;
});
 
// Live clock
const clock = document.getElementById('clock');
const tick = () => clock.textContent = new Date().toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' });
tick();
setInterval(tick, 10000);
 
if (window.Chart) Chart.defaults.color = '#7a9696';
 
// Charts (data comes from PHP)
if (window.Chart) {
    const data = JSON.parse(document.getElementById('chart-data').textContent);
    const colors = ['#d99a1b', '#0f766e', '#4f6fb8', '#c2413b'];
 
    const draw = (id, type, values, options = {}, extra = {}) => {
        const canvas = document.getElementById(id);
        if (!canvas) return null;
        const round = type === 'doughnut';
        const horizontal = options.indexAxis === 'y';
        const counts = { beginAtZero: true, ticks: { precision: 0 } };
        return new Chart(canvas, {
            type,
            data: {
                labels: Object.keys(values),
                datasets: [{ label: 'Count', data: Object.values(values), backgroundColor: '#0f766e', ...extra }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { display: round, position: 'bottom' } },
                scales: round ? {} : { [horizontal ? 'x' : 'y']: counts },
                ...options
            }
        });
    };
 
    const trend = draw('trend', 'line', data.trend, {}, { borderColor: '#0f766e', tension: 0.3 });
    const registrations = data.registrations && draw('registrations', 'bar', data.registrations);
    draw('status', 'doughnut', data.status, {}, { backgroundColor: colors });
    draw('queue', 'doughnut', data.queue, {}, { backgroundColor: ['#eab308', '#4f46e5', '#64748b', '#c2413b'] });
    draw('departments', 'bar', data.departments, { indexAxis: 'y' }, { backgroundColor: ['#7c3aed', '#f59e0b', '#ea580c', '#db2777'], borderRadius: 8 });
    draw('genders', 'doughnut', data.genders, {}, { backgroundColor: ['#2563eb', '#db2777'] });
    draw('byDepartment', 'bar', data.byDepartment, {}, { backgroundColor: ['#f59e0b', '#7c3aed', '#0f766e', '#eab308'], borderRadius: 8 });
 
    // 7 / 30 day switch
    document.querySelectorAll('[data-days]').forEach(button => button.addEventListener('click', () => {
        const days = Number(button.dataset.days);
        [[trend, data.trend], [registrations, data.registrations]].forEach(([chart, series]) => {
            if (!chart) return;
            chart.data.labels = Object.keys(series).slice(-days);
            chart.data.datasets[0].data = Object.values(series).slice(-days);
            chart.update();
        });
        document.querySelectorAll('[data-days]').forEach(b => b.classList.toggle('on', b === button));
    }));
} else {
    document.querySelectorAll('.chart').forEach(box => box.textContent = 'Charts could not load. Check the Chart.js file.');
}
 