const glassStyle = getComputedStyle(document.body);
const chartColors = [1, 2, 3, 4, 5].map(index => glassStyle.getPropertyValue(`--chart-${index}`).trim());
const chartText = glassStyle.getPropertyValue('--muted').trim();
const chartGrid = glassStyle.getPropertyValue('--line').trim();

const googleForm = document.querySelector('[data-google-signin]');
if (googleForm) {
  const host = googleForm.querySelector('.google-button');
  const unavailable = googleForm.querySelector('.google-unavailable');
  const sdk = document.createElement('script');
  sdk.src = 'https://accounts.google.com/gsi/client?hl=vi';
  sdk.addEventListener('error', () => { unavailable.hidden = false; });
  sdk.addEventListener('load', () => {
    const identity = window.google?.accounts?.id;
    if (!identity) {
      unavailable.hidden = false;
      return;
    }
    identity.initialize({
      client_id: googleForm.dataset.clientId,
      nonce: googleForm.dataset.nonce,
      callback: ({ credential }) => {
        googleForm.elements.credential.value = credential;
        googleForm.submit();
      }
    });
    let width = 0;
    const render = () => {
      const available = Math.min(400, Math.floor(googleForm.clientWidth));
      if (available === 0 || width === available) return;
      width = available;
      host.replaceChildren();
      identity.renderButton(host, { theme: 'outline', size: 'large', shape: 'rectangular', text: 'signin_with', locale: 'vi', width: String(width) });
    };
    render();
    new ResizeObserver(render).observe(googleForm);
  });
  document.head.append(sdk);
}

const sidebarToggle = document.querySelector('.glass-sidebar-toggle');
if (sidebarToggle) {
  const frame = sidebarToggle.closest('.glass-frame');
  const storageKey = 'helpdesk.sidebar.compact';
  const setCompact = compact => {
    const label = compact ? 'Mở rộng thanh bên' : 'Thu gọn thanh bên';
    frame.classList.toggle('sidebar-compact', compact);
    sidebarToggle.setAttribute('aria-expanded', String(!compact));
    sidebarToggle.setAttribute('aria-label', label);
    sidebarToggle.title = label;
  };
  try {
    setCompact(localStorage.getItem(storageKey) === 'true');
  } catch {}
  sidebarToggle.hidden = false;
  sidebarToggle.addEventListener('click', () => {
    const compact = sidebarToggle.getAttribute('aria-expanded') === 'true';
    frame.classList.add('sidebar-interacted');
    setCompact(compact);
    try {
      localStorage.setItem(storageKey, String(compact));
    } catch {}
  });
}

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
        borderColor: '#fff6ec',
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
        x: { grid: { display: false }, ticks: { color: chartText, maxRotation: 0, autoSkip: false, callback: (_, index) => {
          const label = Object.keys(values)[index];
          return label.length > 10 ? label.split(/\s+(?=\S+$)/) : label;
        } } },
        y: { beginAtZero: true, grid: { color: chartGrid }, ticks: { color: chartText, precision: 0 } }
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
    button.setAttribute('aria-pressed', String(show));
    button.title = show ? 'Ẩn mật khẩu' : 'Hiện mật khẩu';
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

document.addEventListener('click', event => {
  for (const menu of menus) {
    if (menu.open && !menu.contains(event.target)) menu.open = false;
  }
});
