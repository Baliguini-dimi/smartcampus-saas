/**
 * SmartCampus SaaS v2 — JavaScript Global
 * Sidebar, Toasts, Dropdown, Dark Mode, AJAX helpers, Polling
 */

'use strict';

// ─── Config globale ────────────────────────────────────────────────────────────
const SC = {
  baseUrl:   document.querySelector('meta[name="base-url"]')?.content || '',
  csrfToken: document.querySelector('meta[name="csrf-token"]')?.content || '',

  // ─── AJAX helper ────────────────────────────────────────────────────────────
  async fetch(url, options = {}) {
    const defaults = {
      headers: {
        'X-Requested-With': 'XMLHttpRequest',
        'X-CSRF-Token':     this.csrfToken,
        'Content-Type':     'application/json',
      }
    };
    const config = { ...defaults, ...options };
    if (config.headers) {
      config.headers = { ...defaults.headers, ...options.headers };
    }

    try {
      const res = await fetch(url, config);
      const data = await res.json();
      return { ok: res.ok, status: res.status, data };
    } catch (err) {
      SC.toast('Erreur réseau. Vérifiez votre connexion.', 'error');
      return { ok: false, error: err };
    }
  },

  async post(url, body = {}) {
    return this.fetch(url, {
      method: 'POST',
      body: JSON.stringify(body),
    });
  },

  async get(url) {
    return this.fetch(url, { method: 'GET' });
  },

  // ─── Toasts ─────────────────────────────────────────────────────────────────
  toast(message, type = 'info', duration = 3500) {
    const container = document.getElementById('toastContainer');
    if (!container) return;

    const icons = {
      success: 'fa-check-circle',
      error:   'fa-times-circle',
      warning: 'fa-exclamation-triangle',
      info:    'fa-info-circle',
    };

    const toast = document.createElement('div');
    toast.className = `sc-toast sc-toast--${type}`;
    toast.innerHTML = `
      <i class="fas ${icons[type] || icons.info} sc-toast__icon"></i>
      <span class="sc-toast__text">${message}</span>
      <button class="sc-toast__close" onclick="this.parentElement.remove()">
        <i class="fas fa-times"></i>
      </button>
    `;

    container.appendChild(toast);

    setTimeout(() => {
      toast.classList.add('removing');
      toast.addEventListener('animationend', () => toast.remove());
    }, duration);
  },

  // ─── Confirm dialog ─────────────────────────────────────────────────────────
  confirm(message, title = 'Confirmer') {
    return new Promise(resolve => {
      const modal = document.createElement('div');
      modal.className = 'sc-modal-overlay open';
      modal.innerHTML = `
        <div class="sc-modal" style="max-width:380px">
          <div class="sc-modal__header">
            <div class="sc-modal__title">
              <i class="fas fa-exclamation-triangle" style="color:var(--c-warning)"></i>
              ${title}
            </div>
          </div>
          <div class="sc-modal__body">
            <p style="color:var(--c-text-muted);font-size:.9rem">${message}</p>
          </div>
          <div class="sc-modal__footer">
            <button class="sc-btn sc-btn--ghost" id="confirmNo">Annuler</button>
            <button class="sc-btn sc-btn--danger" id="confirmYes">
              <i class="fas fa-trash"></i> Confirmer
            </button>
          </div>
        </div>
      `;
      document.body.appendChild(modal);

      modal.querySelector('#confirmYes').onclick = () => { modal.remove(); resolve(true); };
      modal.querySelector('#confirmNo').onclick  = () => { modal.remove(); resolve(false); };
      modal.onclick = (e) => { if (e.target === modal) { modal.remove(); resolve(false); } };
    });
  },

  // ─── Loading sur bouton ──────────────────────────────────────────────────────
  setLoading(btn, loading = true) {
    if (!btn) return;
    if (loading) {
      btn.dataset.originalText = btn.innerHTML;
      btn.innerHTML = btn.dataset.loadingText || 'Chargement...';
      btn.classList.add('loading');
      btn.disabled = true;
    } else {
      btn.innerHTML = btn.dataset.originalText || btn.innerHTML;
      btn.classList.remove('loading');
      btn.disabled = false;
    }
  },
};

// ─── DOM Ready ─────────────────────────────────────────────────────────────────
document.addEventListener('DOMContentLoaded', () => {

  // ── Sidebar Toggle (mobile) ──────────────────────────────────────────────────
  const sidebar        = document.getElementById('sidebar');
  const sidebarToggle  = document.getElementById('sidebarToggle');
  const sidebarOverlay = document.getElementById('sidebarOverlay');

  function openSidebar()  {
    sidebar?.classList.add('open');
    sidebarOverlay?.classList.add('open');
    document.body.style.overflow = 'hidden';
  }
  function closeSidebar() {
    sidebar?.classList.remove('open');
    sidebarOverlay?.classList.remove('open');
    document.body.style.overflow = '';
  }

  sidebarToggle?.addEventListener('click', () => {
    sidebar?.classList.contains('open') ? closeSidebar() : openSidebar();
  });
  sidebarOverlay?.addEventListener('click', closeSidebar);

  // ── User Dropdown ────────────────────────────────────────────────────────────
  const userDropdown = document.getElementById('userDropdown');
  const userTrigger  = document.getElementById('userDropdownTrigger');

  userTrigger?.addEventListener('click', (e) => {
    e.stopPropagation();
    userDropdown?.classList.toggle('open');
  });

  document.addEventListener('click', (e) => {
    if (!userDropdown?.contains(e.target)) {
      userDropdown?.classList.remove('open');
    }
  });

  // ── Dark Mode ────────────────────────────────────────────────────────────────
  const savedTheme = localStorage.getItem('sc_theme') || 'light';
  document.documentElement.dataset.theme = savedTheme;

  document.querySelectorAll('[data-toggle-theme]').forEach(btn => {
    btn.addEventListener('click', () => {
      const current = document.documentElement.dataset.theme;
      const next    = current === 'dark' ? 'light' : 'dark';
      document.documentElement.dataset.theme = next;
      localStorage.setItem('sc_theme', next);
      SC.post('/api/preferences', { theme: next });
    });
  });

  // ── Auto-dismiss alertes ─────────────────────────────────────────────────────
  document.querySelectorAll('.sc-alert[data-auto-dismiss]').forEach(alert => {
    setTimeout(() => {
      alert.style.opacity = '0';
      alert.style.transition = 'opacity .3s';
      setTimeout(() => alert.remove(), 300);
    }, 4000);
  });

  // ── Close modal on overlay click ─────────────────────────────────────────────
  document.querySelectorAll('.sc-modal-overlay').forEach(overlay => {
    overlay.addEventListener('click', (e) => {
      if (e.target === overlay) {
        overlay.classList.remove('open');
      }
    });
  });

  // ── Modal triggers ───────────────────────────────────────────────────────────
  document.querySelectorAll('[data-modal]').forEach(btn => {
    btn.addEventListener('click', () => {
      const target = document.getElementById(btn.dataset.modal);
      target?.classList.add('open');
    });
  });
  document.querySelectorAll('[data-modal-close]').forEach(btn => {
    btn.addEventListener('click', () => {
      btn.closest('.sc-modal-overlay')?.classList.remove('open');
    });
  });

  // ── Delete confirmations ─────────────────────────────────────────────────────
  document.querySelectorAll('[data-confirm]').forEach(btn => {
    btn.addEventListener('click', async (e) => {
      e.preventDefault();
      const message = btn.dataset.confirm || 'Êtes-vous sûr de vouloir supprimer cet élément ?';
      const confirmed = await SC.confirm(message);
      if (confirmed) {
        const form = btn.closest('form') || document.getElementById(btn.dataset.form);
        form ? form.submit() : (window.location.href = btn.href || btn.dataset.href);
      }
    });
  });

  // ── Formulaires avec loading ─────────────────────────────────────────────────
  document.querySelectorAll('form[data-loading]').forEach(form => {
    form.addEventListener('submit', () => {
      const btn = form.querySelector('[type="submit"]');
      SC.setLoading(btn, true);
    });
  });

  // ── Polling : notifications et messages non lus ───────────────────────────────
  async function pollNotifications() {
    const res = await SC.get('/api/notifications');
    if (!res.ok) return;

    const count = res.data?.unread_count || 0;
    const badge = document.getElementById('notifCount');
    const msgBadge = document.getElementById('msgBadge');

    if (badge) {
      badge.style.display = count > 0 ? 'flex' : 'none';
      badge.textContent   = count > 9 ? '9+' : count;
    }

    // Messages non lus
    const msgCount = res.data?.unread_messages || 0;
    if (msgBadge) {
      msgBadge.style.display = msgCount > 0 ? 'inline-flex' : 'none';
      msgBadge.textContent   = msgCount > 9 ? '9+' : msgCount;
    }
  }

  // Lancer le polling toutes les 30 secondes
  if (document.getElementById('notifBtn')) {
    pollNotifications();
    setInterval(pollNotifications, 30000);
  }

  // ── Recherche rapide ─────────────────────────────────────────────────────────
  document.getElementById('quickSearchBtn')?.addEventListener('click', () => {
    SC.toast('Recherche rapide — bientôt disponible', 'info');
  });

  // ── Input file preview ───────────────────────────────────────────────────────
  document.querySelectorAll('[data-preview]').forEach(input => {
    input.addEventListener('change', () => {
      const previewId = input.dataset.preview;
      const preview   = document.getElementById(previewId);
      if (!preview || !input.files[0]) return;

      const reader = new FileReader();
      reader.onload = (e) => { preview.src = e.target.result; };
      reader.readAsDataURL(input.files[0]);
    });
  });

  // ── Tabs simples ─────────────────────────────────────────────────────────────
  document.querySelectorAll('[data-tab-trigger]').forEach(tab => {
    tab.addEventListener('click', () => {
      const group  = tab.dataset.tabGroup;
      const target = tab.dataset.tabTrigger;

      document.querySelectorAll(`[data-tab-group="${group}"]`).forEach(t => t.classList.remove('active'));
      document.querySelectorAll(`[data-tab-content][data-tab-group="${group}"]`).forEach(c => c.classList.add('hidden'));

      tab.classList.add('active');
      document.querySelector(`[data-tab-content="${target}"][data-tab-group="${group}"]`)?.classList.remove('hidden');
    });
  });

});

// ─── Export global ─────────────────────────────────────────────────────────────
window.SC = SC;
