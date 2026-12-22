'use strict';

document.addEventListener('submit', (event) => {
    const message = event.target.dataset.confirm;
    if (message && !window.confirm(message)) {
        event.preventDefault();
    }
});

document.addEventListener('click', (event) => {
    const button = event.target.closest('button');
    if (!button) return;

    if ('menu' in button.dataset) {
        const open = document.body.classList.toggle('menu-open');
        button.setAttribute('aria-expanded', String(open));
    } else if ('print' in button.dataset) {
        window.print();
    } else if ('add' in button.dataset || 'remove' in button.dataset) {
        const list = button.closest('[data-items]');
        const rows = list.querySelectorAll('.item-row');
        const clear = (row) => row.querySelectorAll('select, input').forEach((input) => { input.value = ''; });
        if ('add' in button.dataset) {
            const row = rows[0].cloneNode(true);
            clear(row);
            button.before(row);
            row.querySelector('select').focus();
        } else if (rows.length > 1) {
            button.closest('.item-row').remove();
        } else {
            clear(rows[0]); // keep one empty row to copy from
        }
    }
});

// Tooltip for the dashboard chart.
const chart = document.querySelector('.chart');
if (chart) {
    const tip = document.createElement('div');
    tip.className = 'tip';
    tip.hidden = true;
    document.body.append(tip);
    chart.addEventListener('pointermove', (event) => {
        const bar = event.target.closest('[data-tip]');
        tip.hidden = !bar;
        if (bar) {
            tip.textContent = bar.dataset.tip;
            tip.style.left = `${Math.min(event.pageX + 12, document.documentElement.clientWidth - tip.offsetWidth - 8)}px`;
            tip.style.top = `${event.pageY - 36}px`;
        }
    });
    chart.addEventListener('pointerleave', () => { tip.hidden = true; });
}
