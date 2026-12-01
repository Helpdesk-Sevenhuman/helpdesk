const glassStyle = getComputedStyle(document.body);
const chartColors = [1, 2, 3, 4, 5].map(index => glassStyle.getPropertyValue(`--chart-${index}`).trim());
const chartText = glassStyle.getPropertyValue('--muted').trim();
const chartGrid = glassStyle.getPropertyValue('--line').trim();

const googleForm = document.querySelector('[data-google-signin]');
if (googleForm) {
  const host = googleForm.querySelector('.google-button');
  const status = googleForm.querySelector('.google-status');
  const remember = document.querySelector('#password-login [name="remember"]');
  const sdk = document.createElement('script');
  let deadline;
  const showUnavailable = () => {
    host.hidden = true;
    status.hidden = false;
    status.textContent = 'Chưa tải được Google. Hãy tải lại trang hoặc dùng mật khẩu.';
  };
  const sdkTimeout = window.setTimeout(showUnavailable, 8000);
  sdk.src = 'https://accounts.google.com/gsi/client';
  sdk.addEventListener('error', () => {
    window.clearTimeout(sdkTimeout);
    showUnavailable();
  });
  sdk.addEventListener('load', () => {
    window.clearTimeout(sdkTimeout);
    const identity = window.google?.accounts?.id;
    if (!identity) {
      showUnavailable();
      return;
    }
    identity.initialize({
      client_id: googleForm.dataset.clientId,
      nonce: googleForm.dataset.nonce,
      callback: ({ credential }) => {
        if (!credential) {
          showUnavailable();
          return;
        }
        googleForm.elements.credential.value = credential;
        googleForm.elements.remember.value = remember?.checked ? '1' : '0';
        googleForm.requestSubmit();
      }
    });
    let width = 0;
    const render = () => {
      const available = Math.min(400, Math.floor(googleForm.clientWidth));
      if (available === 0 || width === available) return;
      width = available;
      window.clearTimeout(deadline);
      host.hidden = false;
      host.replaceChildren();
      deadline = window.setTimeout(showUnavailable, 8000);
      try {
        identity.renderButton(host, { theme: 'outline', size: 'large', shape: 'pill', text: 'signin_with', logo_alignment: 'left', locale: 'vi', width });
      } catch {
        window.clearTimeout(deadline);
        showUnavailable();
      }
    };
    host.addEventListener('load', event => {
      if (event.target.tagName !== 'IFRAME') return;
      window.clearTimeout(deadline);
      host.hidden = false;
      status.hidden = true;
    }, true);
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

const mobileMenuToggle = document.querySelector('.mobile-menu-toggle');
const mobileSidebar = document.getElementById('mobile-sidebar');
if (mobileMenuToggle && typeof mobileSidebar?.showModal === 'function') {
  const desktopSidebar = document.querySelector('.glass-sidebar');
  const navigation = document.getElementById('glass-sidebar-nav');
  const mobileLinks = mobileSidebar.querySelector('.mobile-sidebar-links');
  const narrowScreen = window.matchMedia('(max-width: 860px)');
  const placeNavigation = () => {
    if (narrowScreen.matches) {
      mobileLinks.append(navigation);
      return;
    }
    const wasOpen = mobileSidebar.open;
    if (wasOpen) mobileSidebar.close();
    desktopSidebar.append(navigation);
    if (wasOpen) (navigation.querySelector('[aria-current="page"]') ?? navigation.querySelector('a'))?.focus();
  };

  mobileMenuToggle.addEventListener('click', () => {
    if (!narrowScreen.matches || mobileSidebar.open) return;
    mobileSidebar.showModal();
    mobileMenuToggle.setAttribute('aria-expanded', 'true');
  });
  mobileSidebar.addEventListener('close', () => {
    if (!mobileSidebar.open) mobileMenuToggle.setAttribute('aria-expanded', 'false');
  });
  mobileSidebar.addEventListener('click', event => {
    if (event.target !== mobileSidebar) return;
    const { left, right, top, bottom } = mobileSidebar.getBoundingClientRect();
    if (event.clientX < left || event.clientX > right || event.clientY < top || event.clientY > bottom) mobileSidebar.close();
  });
  narrowScreen.addEventListener('change', placeNavigation);
  placeNavigation();
  mobileMenuToggle.hidden = false;
  document.body.classList.add('mobile-navigation-ready');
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
