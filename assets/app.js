const chartColors = ['#6559CA', '#726AE2', '#4788CD', '#198C8B', '#9865AE'];

for (const canvas of document.querySelectorAll('canvas[data-chart]')) {
  const values = JSON.parse(canvas.dataset.values);
  const kind = canvas.dataset.chart;
  if (typeof Chart !== 'function') {
    canvas.parentElement.hidden = true;
    continue;
  }
  new Chart(canvas, {
    type: kind,
    data: {
      labels: Object.keys(values),
      datasets: [{
        data: Object.values(values),
        backgroundColor: chartColors,
        borderColor: '#f1f1fc',
        borderWidth: kind === 'bar' ? 0 : 3,
        borderRadius: kind === 'bar' ? 7 : 0,
        maxBarThickness: 42
      }]
    },
    options: {
      maintainAspectRatio: false,
      animation: window.matchMedia('(prefers-reduced-motion: reduce)').matches ? false : { duration: 280 },
      cutout: '67%',
      plugins: { legend: { display: false } },
      scales: kind === 'bar' ? {
        x: { grid: { display: false }, ticks: { color: '#484966', maxRotation: 0, autoSkip: false, callback: (_, index) => {
          const label = Object.keys(values)[index];
          return label.length > 10 ? label.split(/\s+(?=\S+$)/) : label;
        } } },
        y: { beginAtZero: true, grid: { color: '#dcdcF1' }, ticks: { color: '#484966', precision: 0 } }
      } : {}
    }
  });
}

const menus = document.querySelectorAll('.top-actions details');
for (const menu of menus) {
  menu.addEventListener('toggle', () => {
    if (menu.open) {
      for (const other of menus) {
        if (other !== menu) other.open = false;
      }
    }
  });
}

for (const button of document.querySelectorAll('[data-password-toggle]')) {
  const input = document.getElementById(button.getAttribute('aria-controls'));
  if (!input) continue;
  button.hidden = false;
  button.addEventListener('click', () => {
    const show = input.type === 'password';
    input.type = show ? 'text' : 'password';
    button.textContent = show ? 'Ẩn' : 'Hiện';
    button.setAttribute('aria-pressed', String(show));
  });
}
document.addEventListener('keydown', event => {
  if (event.key === 'Escape') {
    for (const menu of menus) {
      if (menu.open) {
        menu.open = false;
        menu.querySelector('summary').focus();
      }
    }
  }
});
