/* ================================================================
   SIDEBAR.JS — Navigation & Layout Logic
   Sistem Monitoring Rencana Aksi Perpres 41 Tahun 2026
   ================================================================ */

/* ----------------------------------------------------------------
   SVG Icons (Lucide-style)
   ---------------------------------------------------------------- */
const ICONS = {
  home: `<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m3 9 9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/></svg>`,
  info: `<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><path d="M12 16v-4"/><path d="M12 8h.01"/></svg>`,
  chart: `<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="20" x2="18" y2="10"/><line x1="12" y1="20" x2="12" y2="4"/><line x1="6" y1="20" x2="6" y2="14"/><line x1="2" y1="20" x2="22" y2="20"/></svg>`,
  logout: `<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>`,
  bell: `<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.73 21a2 2 0 0 1-3.46 0"/></svg>`,
  user: `<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>`,
  chevronDown: `<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="6 9 12 15 18 9"/></svg>`,
  chevronRight: `<svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="9 18 15 12 9 6"/></svg>`,
  menu: `<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="4" y1="12" x2="20" y2="12"/><line x1="4" y1="6" x2="20" y2="6"/><line x1="4" y1="18" x2="20" y2="18"/></svg>`,
  x: `<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>`,
  checkCircle: `<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>`,
  alertCircle: `<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>`,
  clock: `<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>`,
  settings: `<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="3"/><path d="M12 1v4M12 19v4M4.22 4.22l2.83 2.83M16.95 16.95l2.83 2.83M1 12h4M19 12h4M4.22 19.78l2.83-2.83M16.95 7.05l2.83-2.83"/></svg>`,
  shield: `<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>`,
  refreshCw: `<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M23 4v6h-6"/><path d="M1 20v-6h6"/><path d="M3.51 9a9 9 0 0 1 14.85-3.36L23 10"/><path d="M20.49 15a9 9 0 0 1-14.85 3.36L1 14"/></svg>`,
};

/* ----------------------------------------------------------------
   Sidebar HTML Template
   ---------------------------------------------------------------- */
function renderSidebar(activePage) {
  const user = SESSION.currentUser;
  if (!user) return;

  const navItems = [
    { id: 'dashboard', label: 'Dashboard', icon: ICONS.home,  href: 'dashboard.html' },
    { id: 'informasi', label: 'Informasi',  icon: ICONS.info,  href: 'informasi.html' },
    { id: 'monev',     label: 'Monitoring & Evaluasi', icon: ICONS.chart, href: 'monev.html' },
  ];

  const navHTML = navItems.map(item => `
    <a href="${item.href}" class="sidebar-nav-item ${activePage === item.id ? 'active' : ''}" id="nav-${item.id}">
      <span class="nav-icon">${item.icon}</span>
      <span class="nav-label">${item.label}</span>
    </a>
  `).join('');

  const sidebarHTML = `
    <aside class="sidebar" id="sidebar">
      <div class="sidebar-brand">
        <div class="sidebar-logo">
          <span class="sidebar-logo-placeholder">K</span>
        </div>
        <div class="sidebar-brand-text">
          <div class="sidebar-brand-name">Kemenko Perekonomian</div>
          <div class="sidebar-brand-sub">SiMonev Perpres 41/2026</div>
        </div>
      </div>

      <nav class="sidebar-nav">
        <div class="sidebar-section-label">Menu Utama</div>
        ${navHTML}
      </nav>

      <div class="sidebar-footer">
        <div class="sidebar-user">
          <div class="sidebar-avatar">${user.avatar}</div>
          <div class="sidebar-user-info">
            <div class="sidebar-user-name">${user.name}</div>
            <div class="sidebar-user-role">${user.role}</div>
          </div>
        </div>
        <button class="sidebar-logout" onclick="SESSION.logout()">
          ${ICONS.logout}
          <span>Keluar</span>
        </button>
      </div>
    </aside>
    <div class="sidebar-overlay" id="sidebarOverlay" onclick="closeMobileSidebar()"></div>
  `;

  const container = document.getElementById('sidebarContainer');
  if (container) container.innerHTML = sidebarHTML;
}

/* ----------------------------------------------------------------
   Topbar HTML Template
   ---------------------------------------------------------------- */
function renderTopbar(pageTitle, breadcrumbs) {
  const user = SESSION.currentUser;
  if (!user) return;

  const bcHTML = breadcrumbs ? breadcrumbs.map((b, i) => {
    const isLast = i === breadcrumbs.length - 1;
    return isLast
      ? `<span>${b.label}</span>`
      : `<a href="${b.href}">${b.label}</a><span class="breadcrumb-sep">${ICONS.chevronRight}</span>`;
  }).join('') : '';

  const unreadCount = NOTIFIKASI_DATA.filter(n => !n.baca).length;

  const topbarHTML = `
    <header class="topbar" id="topbar">
      <button class="mobile-menu-toggle" id="mobileMenuToggle" onclick="toggleMobileSidebar()" aria-label="Toggle Menu">
        ${ICONS.menu}
      </button>

      <div class="topbar-left">
        <div class="topbar-title">${pageTitle}</div>
        ${bcHTML ? `<nav class="breadcrumb topbar-breadcrumb">${bcHTML}</nav>` : ''}
      </div>

      <div class="topbar-right">
        <!-- Role Switcher -->
        <div class="dropdown" id="roleDropdown">
          <button class="role-selector" onclick="toggleDropdown('roleDropdown')">
            ${ICONS.shield}
            <span class="role-badge">${user.roleCode === 'admin' ? 'ADMIN' : 'OPERATOR'}</span>
            <span>${user.kl ? user.kl.split(' ').slice(-1)[0] : 'Kemenko'}</span>
            ${ICONS.chevronDown}
          </button>
          <div class="dropdown-menu" id="roleDropdownMenu">
            <div class="dropdown-header">Demo Role</div>
            ${USERS.map(u => `
              <button class="dropdown-item ${u.id === user.id ? 'text-accent' : ''}" onclick="switchRole('${u.id}')">
                <span style="width:24px;height:24px;border-radius:50%;background:var(--accent-blue);color:#fff;font-size:10px;font-weight:700;display:inline-flex;align-items:center;justify-content:center;flex-shrink:0">${u.avatar}</span>
                <span>${u.role}</span>
                ${u.id === user.id ? '<span style="margin-left:auto;color:var(--accent-blue)">✓</span>' : ''}
              </button>
            `).join('')}
          </div>
        </div>

        <!-- Notifications -->
        <div class="dropdown" id="notifDropdown">
          <button class="topbar-btn" onclick="toggleDropdown('notifDropdown')" title="Notifikasi">
            ${ICONS.bell}
            ${unreadCount > 0 ? '<span class="notif-dot"></span>' : ''}
          </button>
          <div class="dropdown-menu notif-dropdown" id="notifDropdownMenu">
            <div class="dropdown-header" style="display:flex;justify-content:space-between;align-items:center;padding:10px 14px 6px">
              <span>Notifikasi</span>
              ${unreadCount > 0 ? `<span class="badge badge-danger" style="font-size:10px">${unreadCount} baru</span>` : ''}
            </div>
            ${NOTIFIKASI_DATA.map(n => `
              <div class="notif-item ${!n.baca ? 'unread' : ''}" onclick="markNotifRead('${n.id}')">
                <div class="notif-icon">
                  ${n.type === 'success' ? ICONS.checkCircle : n.type === 'warning' ? ICONS.alertCircle : ICONS.bell}
                </div>
                <div class="notif-text">
                  <div class="notif-title">${n.judul}</div>
                  <div class="notif-time">${n.waktu}</div>
                </div>
              </div>
            `).join('')}
            <div style="padding:8px;text-align:center">
              <a href="#" class="text-sm text-accent" onclick="event.preventDefault(); showToast('Semua notifikasi terbaru telah ditampilkan', 'info');">Lihat semua notifikasi</a>
            </div>
          </div>
        </div>

        <!-- Profile -->
        <div class="dropdown" id="profileDropdown">
          <button class="topbar-profile" onclick="toggleDropdown('profileDropdown')">
            <div class="topbar-avatar">${user.avatar}</div>
            <span class="topbar-user-name">${user.name.split(',')[0]}</span>
            ${ICONS.chevronDown}
          </button>
          <div class="dropdown-menu" id="profileDropdownMenu">
            <div style="padding:12px 14px;border-bottom:1px solid var(--border)">
              <div class="font-semibold text-sm">${user.name}</div>
              <div class="text-xs text-secondary">${user.email}</div>
              <div class="text-xs text-muted mt-sm">${user.unit}</div>
            </div>
            <button class="dropdown-item" onclick="toggleDropdown('profileDropdown'); showToast('Profil pengguna: ' + SESSION.currentUser.name, 'info');">
              ${ICONS.user} Profil Saya
            </button>
            <button class="dropdown-item" onclick="toggleDropdown('profileDropdown'); showToast('Pengaturan akun (Simulasi)', 'info');">
              ${ICONS.settings} Pengaturan
            </button>
            <div class="dropdown-divider"></div>
            <button class="dropdown-item danger" onclick="SESSION.logout()">
              ${ICONS.logout} Keluar
            </button>
          </div>
        </div>
      </div>
    </header>
  `;

  const container = document.getElementById('topbarContainer');
  if (container) container.innerHTML = topbarHTML;
}

/* ----------------------------------------------------------------
   Dropdown Logic
   ---------------------------------------------------------------- */
function toggleDropdown(dropdownId) {
  const dropdown = document.getElementById(dropdownId);
  const menu = document.getElementById(dropdownId + 'Menu');
  if (!dropdown || !menu) return;

  // Close all other dropdowns first
  document.querySelectorAll('.dropdown-menu.open').forEach(m => {
    if (m.id !== dropdownId + 'Menu') m.classList.remove('open');
  });

  menu.classList.toggle('open');
}

// Close dropdowns on outside click
document.addEventListener('click', (e) => {
  if (!e.target.closest('.dropdown')) {
    document.querySelectorAll('.dropdown-menu.open').forEach(m => m.classList.remove('open'));
  }
});

/* ----------------------------------------------------------------
   Mobile Sidebar
   ---------------------------------------------------------------- */
function toggleMobileSidebar() {
  const sidebar = document.getElementById('sidebar');
  const overlay = document.getElementById('sidebarOverlay');
  if (!sidebar) return;
  sidebar.classList.toggle('mobile-open');
  overlay.classList.toggle('visible');
}

function closeMobileSidebar() {
  const sidebar = document.getElementById('sidebar');
  const overlay = document.getElementById('sidebarOverlay');
  if (!sidebar) return;
  sidebar.classList.remove('mobile-open');
  overlay.classList.remove('visible');
}

/* ----------------------------------------------------------------
   Role Switcher
   ---------------------------------------------------------------- */
function switchRole(userId) {
  SESSION.login(userId);
  document.querySelectorAll('.dropdown-menu.open').forEach(m => m.classList.remove('open'));
  showToast('Role berhasil diganti ke: ' + SESSION.currentUser.role, 'success');
  setTimeout(() => window.location.reload(), 800);
}

/* ----------------------------------------------------------------
   Notification
   ---------------------------------------------------------------- */
function markNotifRead(id) {
  const notif = NOTIFIKASI_DATA.find(n => n.id === id);
  if (notif) notif.baca = true;
  document.querySelectorAll('.dropdown-menu.open').forEach(m => m.classList.remove('open'));
}

/* ----------------------------------------------------------------
   Toast Notification System
   ---------------------------------------------------------------- */
function showToast(message, type = 'info', duration = 3500) {
  let container = document.getElementById('toastContainer');
  if (!container) {
    container = document.createElement('div');
    container.id = 'toastContainer';
    container.className = 'toast-container';
    document.body.appendChild(container);
  }

  const iconMap = {
    success: ICONS.checkCircle,
    warning: ICONS.alertCircle,
    error:   ICONS.alertCircle,
    info:    ICONS.bell,
  };

  const toast = document.createElement('div');
  toast.className = `toast ${type}`;
  toast.innerHTML = `
    <div class="toast-icon">${iconMap[type] || iconMap.info}</div>
    <div class="toast-msg">${message}</div>
    <button onclick="this.closest('.toast').remove()" style="background:none;border:none;cursor:pointer;color:var(--text-muted);padding:0 2px;display:flex;align-items:center">${ICONS.x}</button>
  `;

  container.appendChild(toast);

  setTimeout(() => {
    toast.classList.add('hiding');
    setTimeout(() => toast.remove(), 300);
  }, duration);
}

/* ----------------------------------------------------------------
   Modal Helpers
   ---------------------------------------------------------------- */
function openModal(modalId) {
  const overlay = document.getElementById(modalId);
  if (overlay) {
    overlay.classList.add('open');
    document.body.style.overflow = 'hidden';
  }
}

function closeModal(modalId) {
  const overlay = document.getElementById(modalId);
  if (overlay) {
    overlay.classList.remove('open');
    document.body.style.overflow = '';
  }
}

// Close modal on overlay click
document.addEventListener('click', (e) => {
  if (e.target.classList.contains('modal-overlay')) {
    e.target.classList.remove('open');
    document.body.style.overflow = '';
  }
});

// Close modal on Escape
document.addEventListener('keydown', (e) => {
  if (e.key === 'Escape') {
    document.querySelectorAll('.modal-overlay.open').forEach(m => {
      m.classList.remove('open');
      document.body.style.overflow = '';
    });
  }
});

/* ----------------------------------------------------------------
   Tab System
   ---------------------------------------------------------------- */
function initTabs(containerSelector) {
  const containers = document.querySelectorAll(containerSelector || '[data-tabs]');
  containers.forEach(container => {
    const tabs = container.querySelectorAll('.tab-btn');
    const contents = container.querySelectorAll('.tab-content');

    tabs.forEach((tab, idx) => {
      tab.addEventListener('click', () => {
        tabs.forEach(t => t.classList.remove('active'));
        contents.forEach(c => c.classList.remove('active'));
        tab.classList.add('active');
        if (contents[idx]) contents[idx].classList.add('active');
      });
    });
  });
}

/* ----------------------------------------------------------------
   Progress Bar Coloring Helper
   ---------------------------------------------------------------- */
function getProgressClass(progress) {
  if (progress === 100) return 'success';
  if (progress >= 60)   return 'info';
  if (progress >= 30)   return 'warning';
  return 'danger';
}

function getProgressBarStyle(progress) {
  const cls = getProgressClass(progress);
  const colorMap = { success: '#16A34A', info: '#3184DB', warning: '#F59E0B', danger: '#DC2626' };
  return `background:${colorMap[cls]}`;
}

/* ----------------------------------------------------------------
   Auth Guard — redirect to login if not authenticated
   ---------------------------------------------------------------- */
function requireAuth() {
  SESSION.restore();
  if (!SESSION.currentUser) {
    window.location.href = 'index.html';
    return false;
  }
  return true;
}

/* ----------------------------------------------------------------
   Format Helpers
   ---------------------------------------------------------------- */
function formatDate(dateStr) {
  if (!dateStr) return '—';
  const d = new Date(dateStr);
  return d.toLocaleDateString('id-ID', { day: 'numeric', month: 'long', year: 'numeric' });
}

function formatDateShort(dateStr) {
  if (!dateStr) return '—';
  const d = new Date(dateStr);
  return d.toLocaleDateString('id-ID', { day: 'numeric', month: 'short', year: 'numeric' });
}

function getStatusBadge(progress) {
  const s = getStatus(progress);
  const def = STATUS[s];
  return `<span class="badge ${def.badge}">${def.label}</span>`;
}
