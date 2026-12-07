/* USTO Learning v2 — Shared UI Enhancements: Mobile Drawer, Dark Mode, Notification Sound, Course Preview & Styled Modals */
(function () {
  if (window.__USTO_UI_INIT__) return;
  window.__USTO_UI_INIT__ = true;

  const THEME_KEY = 'usto_theme';
  const SOUND_KEY = 'usto_sound';

  // 1. Inject Shared UI CSS (Mobile Drawer, Dark Theme, Modals, Previewer, Skeletons, Toast)
  const style = document.createElement('style');
  style.textContent = `
    .usto-mobile-btn{display:none;border:0;background:#eef2fc;color:#17279c;width:40px;height:40px;border-radius:50%;align-items:center;justify-content:center;font-size:18px;cursor:pointer;flex-shrink:0}
    .usto-drawer-backdrop{display:none;position:fixed;inset:0;background:rgba(12,19,92,.52);z-index:990;backdrop-filter:blur(3px)}
    .usto-drawer-backdrop.open{display:block}
    .usto-icon-btn{border:0;background:#eef2fc;color:#17279c;width:40px;height:40px;border-radius:50%;display:inline-flex;align-items:center;justify-content:center;font-size:15px;cursor:pointer;transition:.16s;flex-shrink:0}
    .usto-icon-btn:hover{background:#e0e7ff}
    .usto-icon-btn.muted{color:#8c98b8;opacity:.75}

    @media(max-width:900px){
      .usto-mobile-btn{display:inline-flex !important}
      aside.sidebar{
        display:flex !important;
        width:262px !important;
        padding:20px 12px 16px !important;
        transform:translateX(-105%);
        transition:transform .22s ease;
        z-index:1005 !important;
        box-shadow:6px 0 30px rgba(10,18,45,.32);
      }
      aside.sidebar .logo span,
      aside.sidebar .menu a span,
      aside.sidebar .sidebar-divider{display:block !important}
      aside.sidebar .menu a{justify-content:flex-start !important;padding:10px 15px !important}
      aside.sidebar.mobile-open{transform:translateX(0)}
      .main{margin-left:0 !important;width:100% !important}
    }

    /* Skeleton loader */
    .usto-skel{height:18px;border-radius:8px;background:linear-gradient(90deg,#edf1fc 25%,#dde5fa 50%,#edf1fc 75%);background-size:200% 100%;animation:ustoShimmer 1.3s infinite}
    @keyframes ustoShimmer{0%{background-position:200% 0}100%{background-position:-200% 0}}

    /* Shared Overlay Modals (Dialog + Course Preview) */
    .usto-ui-overlay{position:fixed;inset:0;background:rgba(14,24,66,.54);z-index:3500;display:none;align-items:center;justify-content:center;padding:16px;backdrop-filter:blur(4px)}
    .usto-ui-overlay.open{display:flex}
    .usto-ui-card{background:#fff;color:#16224b;border-radius:20px;width:min(450px,100%);padding:24px;box-shadow:0 24px 60px rgba(14,24,66,.26);border:1px solid #e2e8f8;animation:ustoPop .16s ease-out}
    .usto-ui-card.preview{width:min(920px,100%);max-height:92vh;display:flex;flex-direction:column;padding:18px}
    @keyframes ustoPop{from{opacity:0;transform:scale(.95)}to{opacity:1;transform:scale(1)}}
    .usto-ui-head{display:flex;align-items:center;justify-content:space-between;gap:12px;margin-bottom:12px}
    .usto-ui-head h3{font-size:16px;font-weight:700;margin:0;color:#142157}
    .usto-ui-close{border:0;background:#eef2ff;color:#142157;width:32px;height:32px;border-radius:10px;cursor:pointer;font-size:15px}
    .usto-ui-body{font-size:13px;line-height:1.55;color:#3d4c7a;margin-bottom:16px}
    .usto-ui-input{width:100%;padding:10px 12px;border:1.5px solid #ccd6f3;border-radius:10px;font:inherit;font-size:13px;margin-top:10px;outline:none}
    .usto-ui-input:focus{border-color:#254edb;box-shadow:0 0 0 3px rgba(37,78,219,.12)}
    .usto-ui-actions{display:flex;justify-content:flex-end;gap:8px}
    .usto-ui-btn{border:1px solid #ccd6f3;background:#fff;color:#142157;border-radius:10px;padding:9px 16px;font:inherit;font-size:12.5px;font-weight:600;cursor:pointer}
    .usto-ui-btn.primary{background:linear-gradient(135deg,#254edb,#4341e4);border-color:transparent;color:#fff}
    .usto-ui-btn.danger{background:#cf263b;border-color:#cf263b;color:#fff}
    .usto-preview-frame{flex:1;min-height:460px;width:100%;border:1px solid #e2e8f8;border-radius:12px;background:#f6f8fd;overflow:hidden;display:flex;align-items:center;justify-content:center}
    .usto-preview-frame iframe{width:100%;height:70vh;border:0}
    .usto-preview-frame video{max-width:100%;max-height:70vh;width:100%;background:#000}

    /* Toast */
    .usto-ui-toast{position:fixed;bottom:24px;right:24px;background:#142157;color:#fff;padding:12px 18px;border-radius:12px;font-size:13px;font-weight:500;z-index:4000;box-shadow:0 12px 32px rgba(14,24,66,.26);display:none;align-items:center;gap:10px;max-width:360px}
    .usto-ui-toast.show{display:flex}
    .usto-ui-toast.err{background:#cf263b}

    /* Dark Mode Overrides */
    body.usto-dark{background:#0d1424 !important;color:#e6ecfb !important}
    body.usto-dark .topbar,
    body.usto-dark .card,
    body.usto-dark .panel,
    body.usto-dark .stat-card,
    body.usto-dark .module-card,
    body.usto-dark .resource-module,
    body.usto-dark .resource-module-header,
    body.usto-dark .faculty-card,
    body.usto-dark .announcement,
    body.usto-dark .usto-ann-card,
    body.usto-dark .ann,
    body.usto-dark .modal-card,
    body.usto-dark .overlay .modal,
    body.usto-dark .enroll-modal,
    body.usto-dark .usto-ui-card,
    body.usto-dark .profile-dropdown{
      background:#151f36 !important;
      border-color:#253356 !important;
      color:#e6ecfb !important;
    }
    body.usto-dark .dep-node,
    body.usto-dark .sys-node,
    body.usto-dark .year-box,
    body.usto-dark .spec-box,
    body.usto-dark .module-item,
    body.usto-dark .upload-course-box,
    body.usto-dark .tp-card,
    body.usto-dark .qz-card,
    body.usto-dark .qz-q,
    body.usto-dark .q-block,
    body.usto-dark .profile-item,
    body.usto-dark .enroll-info-box,
    body.usto-dark .limits-bar{
      background:#1b2845 !important;
      border-color:#2c3c63 !important;
      color:#e6ecfb !important;
    }
    body.usto-dark .hero,
    body.usto-dark .page-banner{
      background:linear-gradient(110deg,#1a2c59,#233a75) !important;
      color:#fff !important;
    }
    body.usto-dark .hero h1,
    body.usto-dark .hero p,
    body.usto-dark .banner-text h1,
    body.usto-dark .banner-text p,
    body.usto-dark h1,body.usto-dark h2,body.usto-dark h3,body.usto-dark h4,
    body.usto-dark strong,body.usto-dark b{
      color:#f1f5ff !important;
    }
    body.usto-dark small,body.usto-dark p,body.usto-dark .muted,
    body.usto-dark .course-info p,body.usto-dark .module-details p,
    body.usto-dark .usto-ann-text{
      color:#a8b6d9 !important;
    }
    body.usto-dark .search,
    body.usto-dark .search-box,
    body.usto-dark .usto-ann-search,
    body.usto-dark input:not(#globalSearch):not(#searchInput):not(#annSearch),
    body.usto-dark select,
    body.usto-dark textarea{
      background:#0f172a !important;
      border-color:#2d3d64 !important;
      color:#e6ecfb !important;
    }
    body.usto-dark .search input,
    body.usto-dark .search-box input,
    body.usto-dark .usto-ann-search input{
      background:transparent !important;
      border:0 !important;
      outline:none !important;
      box-shadow:none !important;
      color:#e6ecfb !important;
    }
    body.usto-dark th{background:#1c2947 !important;color:#b7c5e8 !important}
    body.usto-dark td{border-color:#253356 !important;color:#dbe4fb !important}
    body.usto-dark .usto-icon-btn,
    body.usto-dark .usto-mobile-btn,
    body.usto-dark .btn:not(.primary):not(.del):not(.ok):not(.danger):not(.success),
    body.usto-dark .open-btn,
    body.usto-dark .sub-tab:not(.active),
    body.usto-dark .res-tab:not(.active),
    body.usto-dark .view:not(.on),
    body.usto-dark .tab:not(.on),
    body.usto-dark .chipf:not(.on),
    body.usto-dark a.download-btn{
      background:#1d2b4c !important;
      border-color:#30426e !important;
      color:#dce6ff !important;
    }
    body.usto-dark .mod:hover,body.usto-dark .course-row:hover{background:#1d2b4c !important}
    body.usto-dark .mod.active{background:#243866 !important;border-color:#4467b8 !important}
    body.usto-dark .usto-ui-body{color:#c9d6f4 !important}
  `;
  document.head.appendChild(style);

  // 2. Web Audio API Notification Sound Engine (zero external audio files needed)
  let audioCtx = null;
  function unlockAudio() {
    try {
      const Ctx = window.AudioContext || window.webkitAudioContext;
      if (Ctx && !audioCtx) audioCtx = new Ctx();
      if (audioCtx && audioCtx.state === 'suspended') audioCtx.resume().catch(() => {});
    } catch {}
  }
  document.addEventListener('pointerdown', unlockAudio, { once: true, passive: true });
  document.addEventListener('keydown', unlockAudio, { once: true, passive: true });

  window.isUstoSoundEnabled = function () {
    try { return localStorage.getItem(SOUND_KEY) !== 'off'; } catch { return true; }
  };

  window.ustoPlayNotifSound = function (kind) {
    if (!window.isUstoSoundEnabled()) return;
    try {
      const Ctx = window.AudioContext || window.webkitAudioContext;
      if (!Ctx) return;
      if (!audioCtx) audioCtx = new Ctx();
      if (audioCtx.state === 'suspended') audioCtx.resume().catch(() => {});
      const now = audioCtx.currentTime;
      const notes = kind === 'error' ? [340, 260] : [587.33, 880]; // D5 -> A5 chime
      notes.forEach((freq, i) => {
        const osc = audioCtx.createOscillator();
        const gain = audioCtx.createGain();
        osc.type = kind === 'error' ? 'triangle' : 'sine';
        osc.frequency.setValueAtTime(freq, now + i * 0.09);
        gain.gain.setValueAtTime(0.001, now + i * 0.09);
        gain.gain.exponentialRampToValueAtTime(0.11, now + i * 0.09 + 0.02);
        gain.gain.exponentialRampToValueAtTime(0.001, now + i * 0.09 + 0.24);
        osc.connect(gain);
        gain.connect(audioCtx.destination);
        osc.start(now + i * 0.09);
        osc.stop(now + i * 0.09 + 0.25);
      });
    } catch {}
  };

  // Watch notification badges/bells so an incoming count bump plays a sound automatically
  // and hide any badge whose count is 0
  const lastBadgeCounts = new Map();
  function syncBadgeVisibility(el, val) {
    if (!el) return;
    if (val <= 0) {
      el.style.display = 'none';
    } else if (el.style.display === 'none') {
      el.style.display = el.tagName === 'SPAN' || el.tagName === 'EM' ? 'flex' : 'inline-flex';
    }
  }
  function watchNotificationCounters() {
    const ids = ['annBell', 'annBadge', 'bellN', 'navBadge', 'tabAdm', 'notificationCount', 'pendingBadge'];
    const soundIds = new Set(['annBell', 'bellN', 'notificationCount', 'pendingBadge']);
    ids.forEach(id => {
      const el = document.getElementById(id);
      if (!el) return;
      const initialVal = parseInt(el.textContent || '0', 10) || 0;
      lastBadgeCounts.set(id, initialVal);
      syncBadgeVisibility(el, initialVal);
      const obs = new MutationObserver(() => {
        const val = parseInt(el.textContent || '0', 10) || 0;
        syncBadgeVisibility(el, val);
        const prev = lastBadgeCounts.get(id) ?? 0;
        lastBadgeCounts.set(id, val);
        if (soundIds.has(id) && val > prev) window.ustoPlayNotifSound('notif');
      });
      obs.observe(el, { childList: true, characterData: true, subtree: true });
    });
  }

  // 3. Shared Toast & Styled Confirm / Prompt / Alert / Preview Modals
  function ensureOverlays() {
    if (document.getElementById('ustoDialogOverlay')) return;
    const html = `
      <div class="usto-ui-overlay" id="ustoDialogOverlay">
        <div class="usto-ui-card" role="dialog" aria-modal="true">
          <div class="usto-ui-head">
            <h3 id="ustoDialogTitle">Confirmation</h3>
            <button type="button" class="usto-ui-close" id="ustoDialogClose"><i class="fa-solid fa-xmark"></i></button>
          </div>
          <div class="usto-ui-body" id="ustoDialogBody"></div>
          <div class="usto-ui-actions" id="ustoDialogActions"></div>
        </div>
      </div>
      <div class="usto-ui-overlay" id="ustoPreviewOverlay">
        <div class="usto-ui-card preview" role="dialog" aria-modal="true">
          <div class="usto-ui-head">
            <h3 id="ustoPreviewTitle"><i class="fa-solid fa-eye"></i> Aperçu du support</h3>
            <div style="display:flex;gap:8px;align-items:center">
              <a class="usto-ui-btn primary" id="ustoPreviewDownload" href="#" target="_blank" rel="noopener"><i class="fa-solid fa-download"></i> Télécharger</a>
              <button type="button" class="usto-ui-close" id="ustoPreviewClose"><i class="fa-solid fa-xmark"></i></button>
            </div>
          </div>
          <div class="usto-preview-frame" id="ustoPreviewFrame"></div>
        </div>
      </div>
      <div class="usto-ui-toast" id="ustoUiToast"></div>
    `;
    document.body.insertAdjacentHTML('beforeend', html);

    document.getElementById('ustoPreviewClose').onclick = () => {
      document.getElementById('ustoPreviewOverlay').classList.remove('open');
      document.getElementById('ustoPreviewFrame').innerHTML = '';
    };
    document.getElementById('ustoPreviewOverlay').addEventListener('mousedown', e => {
      if (e.target.id === 'ustoPreviewOverlay') document.getElementById('ustoPreviewClose').click();
    });
  }

  const tr = s => (typeof window.ustoT === 'function' ? window.ustoT(s) : String(s ?? ''));

  window.ustoToast = function (msg, isError) {
    ensureOverlays();
    const t = document.getElementById('ustoUiToast');
    t.className = 'usto-ui-toast show' + (isError ? ' err' : '');
    t.innerHTML = `<i class="fa-solid ${isError ? 'fa-circle-exclamation' : 'fa-circle-check'}"></i><span>${String(tr(msg) ?? '').replace(/</g, '&lt;')}</span>`;
    window.ustoPlayNotifSound(isError ? 'error' : 'notif');
    clearTimeout(t._tm);
    t._tm = setTimeout(() => { t.classList.remove('show'); }, 3200);
  };

  window.ustoConfirm = function (message, title, danger) {
    ensureOverlays();
    return new Promise(resolve => {
      const ov = document.getElementById('ustoDialogOverlay');
      document.getElementById('ustoDialogTitle').textContent = tr(title || 'Confirmation');
      document.getElementById('ustoDialogBody').textContent = tr(message);
      const acts = document.getElementById('ustoDialogActions');
      acts.innerHTML = `
        <button type="button" class="usto-ui-btn" id="ustoDlgNo">${escHtml(tr('Annuler'))}</button>
        <button type="button" class="usto-ui-btn ${danger === false ? 'primary' : 'danger'}" id="ustoDlgYes">${escHtml(tr('Confirmer'))}</button>
      `;
      const finish = val => { ov.classList.remove('open'); resolve(val); };
      document.getElementById('ustoDlgNo').onclick = () => finish(false);
      document.getElementById('ustoDialogClose').onclick = () => finish(false);
      document.getElementById('ustoDlgYes').onclick = () => finish(true);
      ov.classList.add('open');
      setTimeout(() => document.getElementById('ustoDlgYes').focus(), 40);
    });
  };

  window.ustoConfirmLogout = function (logoutUrl) {
    ensureOverlays();
    const ov = document.getElementById('ustoDialogOverlay');
    document.getElementById('ustoDialogTitle').textContent = tr('Confirmer la déconnexion');
    document.getElementById('ustoDialogBody').innerHTML = `
      <div style="text-align:center;padding:6px 4px">
        <div style="width:56px;height:56px;border-radius:16px;background:#fff0f2;color:#cf263b;display:grid;place-items:center;font-size:23px;margin:0 auto 14px">
          <i class="fa-solid fa-right-from-bracket"></i>
        </div>
        <p style="margin:0;font-size:13.5px;line-height:1.6">${escHtml(tr('Voulez-vous vraiment vous déconnecter et quitter votre espace USTO Learning ?'))}</p>
      </div>
    `;
    const acts = document.getElementById('ustoDialogActions');
    acts.style.justifyContent = 'center';
    acts.innerHTML = `
      <button type="button" class="usto-ui-btn" id="ustoLogoutNo">${escHtml(tr('Annuler'))}</button>
      <button type="button" class="usto-ui-btn danger" id="ustoLogoutYes"><i class="fa-solid fa-right-from-bracket"></i> ${escHtml(tr('Oui, me déconnecter'))}</button>
    `;
    const closeDlg = () => {
      ov.classList.remove('open');
      acts.style.justifyContent = '';
    };
    document.getElementById('ustoLogoutNo').onclick = closeDlg;
    document.getElementById('ustoDialogClose').onclick = closeDlg;
    document.getElementById('ustoLogoutYes').onclick = () => {
      closeDlg();
      if (typeof window.__USTO_PREVIEW_NAV__ === 'function') {
        window.__USTO_PREVIEW_NAV__('connecter.html');
      } else {
        window.location.href = logoutUrl || 'logout.php';
      }
    };
    ov.classList.add('open');
    setTimeout(() => document.getElementById('ustoLogoutNo').focus(), 40);
  };

  window.ustoAlert = function (message, title) {
    ensureOverlays();
    return new Promise(resolve => {
      const ov = document.getElementById('ustoDialogOverlay');
      document.getElementById('ustoDialogTitle').textContent = title || 'Information';
      document.getElementById('ustoDialogBody').textContent = message;
      const acts = document.getElementById('ustoDialogActions');
      acts.innerHTML = `<button type="button" class="usto-ui-btn primary" id="ustoDlgOk">OK</button>`;
      const finish = () => { ov.classList.remove('open'); resolve(); };
      document.getElementById('ustoDlgOk').onclick = finish;
      document.getElementById('ustoDialogClose').onclick = finish;
      ov.classList.add('open');
      setTimeout(() => document.getElementById('ustoDlgOk').focus(), 40);
    });
  };

  window.ustoPrompt = function (message, title, placeholder) {
    ensureOverlays();
    return new Promise(resolve => {
      const ov = document.getElementById('ustoDialogOverlay');
      document.getElementById('ustoDialogTitle').textContent = title || 'Saisie requise';
      const body = document.getElementById('ustoDialogBody');
      body.innerHTML = `<div>${String(message).replace(/</g, '&lt;')}</div><input class="usto-ui-input" id="ustoDlgInput" placeholder="${String(placeholder || '').replace(/"/g, '&quot;')}">`;
      const acts = document.getElementById('ustoDialogActions');
      acts.innerHTML = `
        <button type="button" class="usto-ui-btn" id="ustoDlgCancel">Annuler</button>
        <button type="button" class="usto-ui-btn primary" id="ustoDlgSave">Valider</button>
      `;
      const inp = document.getElementById('ustoDlgInput');
      const finish = val => { ov.classList.remove('open'); resolve(val); };
      document.getElementById('ustoDlgCancel').onclick = () => finish(null);
      document.getElementById('ustoDialogClose').onclick = () => finish(null);
      document.getElementById('ustoDlgSave').onclick = () => finish(inp.value);
      inp.addEventListener('keydown', e => { if (e.key === 'Enter') { e.preventDefault(); finish(inp.value); } });
      ov.classList.add('open');
      setTimeout(() => inp.focus(), 40);
    });
  };

  window.ustoPreviewCourse = function (courseId, title, originalName, type) {
    ensureOverlays();
    const docType = type || 'course';
    const ext = String(originalName || '').split('.').pop().toLowerCase();
    const dlUrl = `download.php?type=${encodeURIComponent(docType)}&id=${courseId}`;
    const inlineUrl = `${dlUrl}&inline=1`;
    document.getElementById('ustoPreviewTitle').textContent = title || originalName || 'Aperçu du support';
    const dlBtn = document.getElementById('ustoPreviewDownload');
    dlBtn.href = dlUrl;
    dlBtn.setAttribute('download', originalName || 'document.pdf');
    const frame = document.getElementById('ustoPreviewFrame');

    if (typeof window.__USTO_PREVIEW_FILE__ === 'function') {
      const previewData = window.__USTO_PREVIEW_FILE__(docType, courseId, title, originalName);
      if (previewData) {
        if (previewData.downloadUrl) {
          dlBtn.href = previewData.downloadUrl;
          dlBtn.removeAttribute('target');
        }
        if (previewData.html) {
          frame.innerHTML = previewData.html;
          document.getElementById('ustoPreviewOverlay').classList.add('open');
          return;
        }
      }
    }

    if (ext === 'pdf') {
      frame.innerHTML = `<iframe src="${inlineUrl}" title="Aperçu PDF"></iframe>`;
    } else if (ext === 'mp4') {
      frame.innerHTML = `<video controls autoplay src="${inlineUrl}"></video>`;
    } else if (ext === 'mp3') {
      frame.innerHTML = `<div style="padding:36px;text-align:center;width:100%"><i class="fa-solid fa-headphones" style="font-size:48px;color:#2f5bea;margin-bottom:16px;display:block"></i><audio controls autoplay style="width:min(420px,100%)" src="${inlineUrl}"></audio></div>`;
    } else {
      frame.innerHTML = `<div style="padding:36px;text-align:center"><i class="fa-solid fa-file" style="font-size:46px;color:#6b7392;margin-bottom:12px;display:block"></i><p style="margin-bottom:14px">L'aperçu direct n'est pas disponible pour les fichiers <strong>.${ext.toUpperCase()}</strong>.</p><a class="usto-ui-btn primary" href="${dlUrl}" target="_blank" rel="noopener"><i class="fa-solid fa-download"></i> Télécharger le fichier</a></div>`;
    }
    document.getElementById('ustoPreviewOverlay').classList.add('open');
  };

  window.ustoPreviewTimetable = function (ttId, title, originalName) {
    return window.ustoPreviewCourse(ttId, title, originalName || 'emploi_du_temps.pdf', 'timetable');
  };

  // 4. Mount Topbar Controls (Mobile Hamburger, Dark Mode Toggle, Notification Sound Toggle)
  function initTopbarAndMobileDrawer() {
    const topbar = document.querySelector('.topbar');
    const sidebar = document.querySelector('aside.sidebar');
    if (sidebar) {
      const backdrop = document.createElement('div');
      backdrop.className = 'usto-drawer-backdrop';
      document.body.appendChild(backdrop);

      const closeDrawer = () => {
        sidebar.classList.remove('mobile-open');
        backdrop.classList.remove('open');
      };
      backdrop.addEventListener('click', closeDrawer);
      sidebar.querySelectorAll('a').forEach(a => a.addEventListener('click', closeDrawer));

      if (topbar) {
        const mobBtn = document.createElement('button');
        mobBtn.type = 'button';
        mobBtn.className = 'usto-mobile-btn';
        mobBtn.title = 'Menu';
        mobBtn.setAttribute('aria-label', 'Ouvrir le menu');
        mobBtn.innerHTML = '<i class="fa-solid fa-bars"></i>';
        mobBtn.addEventListener('click', () => {
          const open = sidebar.classList.toggle('mobile-open');
          backdrop.classList.toggle('open', open);
        });
        topbar.insertBefore(mobBtn, topbar.firstChild);
      }
    }

    // Apply saved theme immediately
    try {
      if (localStorage.getItem(THEME_KEY) === 'dark') document.body.classList.add('usto-dark');
    } catch {}

    const rightBox = document.querySelector('.top-actions, .top-right');
    if (rightBox) {
      // Sound button
      const sndBtn = document.createElement('button');
      sndBtn.type = 'button';
      sndBtn.id = 'ustoTopSoundBtn';
      sndBtn.className = 'usto-icon-btn' + (window.isUstoSoundEnabled() ? '' : ' muted');
      sndBtn.title = 'Activer / désactiver le son des notifications';
      const syncSndIcon = () => {
        const on = window.isUstoSoundEnabled();
        sndBtn.className = 'usto-icon-btn' + (on ? '' : ' muted');
        sndBtn.innerHTML = `<i class="fa-solid ${on ? 'fa-volume-high' : 'fa-volume-xmark'}"></i>`;
        document.querySelectorAll('[data-usto-pref="sound"]').forEach(el => { el.checked = on; });
      };
      syncSndIcon();
      sndBtn.addEventListener('click', () => {
        const next = !window.isUstoSoundEnabled();
        try { localStorage.setItem(SOUND_KEY, next ? 'on' : 'off'); } catch {}
        syncSndIcon();
        if (next) window.ustoPlayNotifSound('notif');
      });

      // Dark mode button
      const themeBtn = document.createElement('button');
      themeBtn.type = 'button';
      themeBtn.id = 'ustoTopThemeBtn';
      themeBtn.className = 'usto-icon-btn';
      themeBtn.title = 'Mode Clair / Sombre';
      const syncThemeIcon = () => {
        const dark = document.body.classList.contains('usto-dark');
        themeBtn.innerHTML = `<i class="fa-solid ${dark ? 'fa-sun' : 'fa-moon'}"></i>`;
        document.querySelectorAll('[data-usto-pref="dark"]').forEach(el => { el.checked = dark; });
      };
      syncThemeIcon();
      themeBtn.addEventListener('click', () => {
        const dark = document.body.classList.toggle('usto-dark');
        try { localStorage.setItem(THEME_KEY, dark ? 'dark' : 'light'); } catch {}
        syncThemeIcon();
      });

      window.ustoSyncPrefsUI = function () {
        syncSndIcon();
        syncThemeIcon();
        if (typeof window.ustoSyncLangUI === 'function') window.ustoSyncLangUI();
      };

      document.addEventListener('change', e => {
        const sw = e.target && e.target.closest ? e.target.closest('[data-usto-pref]') : null;
        if (!sw) return;
        if (sw.dataset.ustoPref === 'dark') {
          document.body.classList.toggle('usto-dark', !!sw.checked);
          try { localStorage.setItem(THEME_KEY, sw.checked ? 'dark' : 'light'); } catch {}
          syncThemeIcon();
        } else if (sw.dataset.ustoPref === 'sound') {
          try { localStorage.setItem(SOUND_KEY, sw.checked ? 'on' : 'off'); } catch {}
          syncSndIcon();
          if (sw.checked) window.ustoPlayNotifSound('notif');
        }
      });

      const langWrap = document.createElement('div');
      langWrap.className = 'usto-lang-switch';
      langWrap.id = 'ustoTopLangSwitch';
      langWrap.setAttribute('role', 'group');
      langWrap.setAttribute('aria-label', 'Language');
      langWrap.innerHTML = `
        <i class="fa-solid fa-globe usto-lang-ico"></i>
        <button type="button" class="usto-lang-btn" data-usto-lang="fr" title="Français">FR</button>
        <button type="button" class="usto-lang-btn" data-usto-lang="en" title="English">EN</button>
      `;

      rightBox.insertBefore(sndBtn, rightBox.firstChild);
      rightBox.insertBefore(themeBtn, rightBox.firstChild);
      rightBox.insertBefore(langWrap, rightBox.firstChild);
      if (typeof window.ustoSyncLangUI === 'function') window.ustoSyncLangUI();
    }

    initTopbarProfileDropdown();
  }

  function escHtml(v) {
    return String(v ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
  }

  let teacherCsrfToken = '';

  window.ustoCheckPasswordRules = function (pwd) {
    const s = String(pwd || '');
    return {
      len: s.length >= 8 && s.length <= 128,
      upper: /[A-Z]/.test(s),
      lower: /[a-z]/.test(s),
      digit: /[0-9]/.test(s),
      special: /[^a-zA-Z0-9\s]/.test(s)
    };
  };

  window.ustoIsPasswordPolicyMet = function (pwd) {
    const r = window.ustoCheckPasswordRules(pwd);
    return r.len && r.upper && r.lower && r.digit && r.special;
  };

  window.ustoRenderPasswordRules = function (listEl, pwd) {
    if (!listEl) return;
    const val = String(pwd || '');
    const r = window.ustoCheckPasswordRules(val);
    const items = [
      ['len', '8 caractères minimum'],
      ['upper', '1 lettre majuscule (A-Z)'],
      ['lower', '1 lettre minuscule (a-z)'],
      ['digit', '1 chiffre (0-9)'],
      ['special', '1 caractère spécial (!@#$...)']
    ];
    listEl.innerHTML = items.map(([k, label]) => {
      const ok = r[k];
      const cls = !val ? '' : (ok ? 'ok' : 'bad');
      const icon = ok ? 'fa-circle-check' : (!val ? 'fa-regular fa-circle' : 'fa-circle-xmark');
      return `<li class="usto-pwd-rule ${cls}"><i class="fa-solid ${icon}"></i><span>${escHtml(label)}</span></li>`;
    }).join('');
  };

  window.ustoSetPwdMsg = function (el, text, isOk) {
    if (!el) return;
    if (!text) {
      el.className = 'usto-pwd-msg';
      el.innerHTML = '';
      return;
    }
    el.className = 'usto-pwd-msg ' + (isOk ? 'ok' : 'err');
    el.innerHTML = `<i class="fa-solid ${isOk ? 'fa-circle-check' : 'fa-circle-exclamation'}"></i><span>${escHtml(text)}</span>`;
  };

  document.addEventListener('click', e => {
    const eyeBtn = e.target && e.target.closest ? e.target.closest('[data-pwd-toggle]') : null;
    if (!eyeBtn) return;
    const targetId = eyeBtn.getAttribute('data-pwd-toggle');
    const inp = targetId ? document.getElementById(targetId) : null;
    if (!inp) return;
    const isHidden = inp.type === 'password';
    inp.type = isHidden ? 'text' : 'password';
    const ic = eyeBtn.querySelector('i');
    if (ic) {
      ic.classList.toggle('fa-eye', !isHidden);
      ic.classList.toggle('fa-eye-slash', isHidden);
    }
  });

  window.openTeacherSettingsModal = async function () {
    ensureOverlays();
    let overlay = document.getElementById('ustoTeacherSettingsOverlay');
    if (!overlay) {
      document.body.insertAdjacentHTML('beforeend', `
        <div class="usto-ui-overlay" id="ustoTeacherSettingsOverlay">
          <div class="usto-ui-card" style="width:min(580px,100%);max-height:92vh;overflow-y:auto" role="dialog" aria-modal="true">
            <div class="usto-ui-head">
              <h3><i class="fa-solid fa-sliders" style="margin-right:8px;color:var(--usto-royal)"></i>Profil, Paramètres &amp; Sécurité</h3>
              <button type="button" class="usto-ui-close" id="ustoTeacherSettingsClose"><i class="fa-solid fa-xmark"></i></button>
            </div>
            <div class="usto-ui-body" style="margin-bottom:10px">
              <div style="display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:10px;margin-bottom:14px">
                <div style="padding:11px 13px;border:1px solid var(--usto-border);border-radius:12px;background:var(--usto-surface-alt)">
                  <small style="display:block;font-size:11px;color:var(--usto-muted)">Nom complet</small>
                  <strong id="tProfFullName" style="font-size:13px;color:var(--usto-navy)">Enseignant</strong>
                </div>
                <div style="padding:11px 13px;border:1px solid var(--usto-border);border-radius:12px;background:var(--usto-surface-alt)">
                  <small style="display:block;font-size:11px;color:var(--usto-muted)">Matricule enseignant</small>
                  <strong id="tProfMat" style="font-size:13px;color:var(--usto-navy)">—</strong>
                </div>
                <div style="grid-column:1/-1;padding:11px 13px;border:1px solid var(--usto-border);border-radius:12px;background:var(--usto-surface-alt)">
                  <small style="display:block;font-size:11px;color:var(--usto-muted)">Adresse e-mail</small>
                  <strong id="tProfEmail" style="font-size:13px;color:var(--usto-navy)">—</strong>
                </div>
              </div>

              <div style="border-top:1px solid var(--usto-border);padding-top:14px;margin-bottom:16px">
                <div style="display:flex;align-items:center;gap:8px;margin-bottom:10px">
                  <i class="fa-solid fa-shield-halved" style="color:var(--usto-royal);font-size:15px"></i>
                  <strong style="font-size:14px;color:var(--usto-navy)">Sécurité — Modifier mon mot de passe</strong>
                </div>
                <div class="usto-sec-note">
                  <i class="fa-solid fa-lock"></i>
                  <span>Pour votre sécurité, saisissez votre mot de passe actuel. Après modification, vos autres sessions actives seront automatiquement déconnectées.</span>
                </div>
                <form id="teacherPwdForm" class="usto-sec-form">
                  <div class="usto-sec-field">
                    <label for="tCurPwd">Mot de passe actuel</label>
                    <div class="usto-pwd-wrap">
                      <input id="tCurPwd" type="password" autocomplete="current-password" required placeholder="Saisissez votre mot de passe actuel">
                      <button type="button" class="usto-pwd-eye" data-pwd-toggle="tCurPwd" aria-label="Afficher ou masquer"><i class="fa-regular fa-eye"></i></button>
                    </div>
                  </div>
                  <div class="usto-sec-field">
                    <label for="tNewPwd">Nouveau mot de passe</label>
                    <div class="usto-pwd-wrap">
                      <input id="tNewPwd" type="password" autocomplete="new-password" minlength="8" required placeholder="Minimum 8 caractères sécurisés">
                      <button type="button" class="usto-pwd-eye" data-pwd-toggle="tNewPwd" aria-label="Afficher ou masquer"><i class="fa-regular fa-eye"></i></button>
                    </div>
                  </div>
                  <ul class="usto-pwd-rules" id="tPwdRules"></ul>
                  <div class="usto-sec-field">
                    <label for="tConfPwd">Confirmer le nouveau mot de passe</label>
                    <div class="usto-pwd-wrap">
                      <input id="tConfPwd" type="password" autocomplete="new-password" minlength="8" required placeholder="Retapez le nouveau mot de passe">
                      <button type="button" class="usto-pwd-eye" data-pwd-toggle="tConfPwd" aria-label="Afficher ou masquer"><i class="fa-regular fa-eye"></i></button>
                    </div>
                  </div>
                  <div id="tPwdMsg" class="usto-pwd-msg" role="status" aria-live="polite"></div>
                  <button type="submit" class="usto-sec-submit" id="tPwdBtn">
                    <i class="fa-solid fa-key"></i> Mettre à jour mon mot de passe
                  </button>
                </form>
              </div>

              <div style="border-top:1px solid var(--usto-border);padding-top:6px">
                <div class="usto-pref-row">
                  <div>
                    <strong>Langue de la plateforme</strong>
                    <small>Choisir entre Français (FR) et Anglais (EN)</small>
                  </div>
                  <div class="usto-lang-switch" role="group" aria-label="Language">
                    <i class="fa-solid fa-globe usto-lang-ico"></i>
                    <button type="button" class="usto-lang-btn" data-usto-lang="fr">FR</button>
                    <button type="button" class="usto-lang-btn" data-usto-lang="en">EN</button>
                  </div>
                </div>
                <div class="usto-pref-row">
                  <div>
                    <strong>Mode sombre</strong>
                    <small>Adapter les couleurs de l'espace enseignant</small>
                  </div>
                  <input type="checkbox" class="usto-switch" data-usto-pref="dark">
                </div>
                <div class="usto-pref-row">
                  <div>
                    <strong>Son des notifications</strong>
                    <small>Alerte sonore lors des nouvelles annonces</small>
                  </div>
                  <input type="checkbox" class="usto-switch" data-usto-pref="sound">
                </div>
              </div>
            </div>
            <div class="usto-ui-actions">
              <button type="button" class="usto-ui-btn" id="ustoTeacherSettingsOk">Fermer</button>
            </div>
          </div>
        </div>
      `);
      overlay = document.getElementById('ustoTeacherSettingsOverlay');
      const closeFn = () => overlay.classList.remove('open');
      document.getElementById('ustoTeacherSettingsClose').onclick = closeFn;
      document.getElementById('ustoTeacherSettingsOk').onclick = closeFn;
      overlay.addEventListener('mousedown', e => { if (e.target === overlay) closeFn(); });

      const newPwdInp = document.getElementById('tNewPwd');
      const rulesBox = document.getElementById('tPwdRules');
      window.ustoRenderPasswordRules(rulesBox, '');
      newPwdInp.addEventListener('input', () => window.ustoRenderPasswordRules(rulesBox, newPwdInp.value));

      document.getElementById('teacherPwdForm').addEventListener('submit', async e => {
        e.preventDefault();
        const cur = document.getElementById('tCurPwd').value;
        const np = document.getElementById('tNewPwd').value;
        const cp = document.getElementById('tConfPwd').value;
        const msgBox = document.getElementById('tPwdMsg');
        const btn = document.getElementById('tPwdBtn');
        window.ustoSetPwdMsg(msgBox, '', false);

        if (!cur || !np || !cp) {
          window.ustoSetPwdMsg(msgBox, 'Veuillez remplir tous les champs.', false);
          return;
        }
        if (np !== cp) {
          window.ustoSetPwdMsg(msgBox, 'La confirmation ne correspond pas au nouveau mot de passe.', false);
          return;
        }
        if (!window.ustoIsPasswordPolicyMet(np)) {
          window.ustoSetPwdMsg(msgBox, 'Le nouveau mot de passe ne respecte pas tous les critères de sécurité.', false);
          return;
        }

        btn.disabled = true;
        try {
          const r = await fetch('api/profil.php', {
            method: 'POST',
            headers: {
              'Content-Type': 'application/json',
              'X-CSRF-Token': teacherCsrfToken
            },
            credentials: 'same-origin',
            body: JSON.stringify({
              action: 'change_password',
              csrf_token: teacherCsrfToken,
              current_password: cur,
              new_password: np,
              confirm_password: cp
            })
          });
          const j = await r.json();
          if (r.status === 401 || j.session_invalidated) {
            window.location.replace('connecter.html');
            return;
          }
          if (!r.ok || !j.success) throw new Error(j.message || 'Impossible de mettre à jour le mot de passe.');
          if (j.csrf_token) teacherCsrfToken = j.csrf_token;
          e.target.reset();
          window.ustoRenderPasswordRules(rulesBox, '');
          window.ustoSetPwdMsg(msgBox, j.message || 'Mot de passe mis à jour.', true);
          window.ustoToast('Mot de passe enseignant mis à jour.');
        } catch (err) {
          window.ustoSetPwdMsg(msgBox, err.message || 'Erreur lors de la mise à jour.', false);
        } finally {
          btn.disabled = false;
        }
      });
    }
    if (window.ustoSyncPrefsUI) window.ustoSyncPrefsUI();
    window.ustoSetPwdMsg(document.getElementById('tPwdMsg'), '', false);
    window.ustoRenderPasswordRules(document.getElementById('tPwdRules'), document.getElementById('tNewPwd')?.value || '');
    overlay.classList.add('open');

    const nameEl = document.getElementById('tProfFullName');
    const matEl = document.getElementById('tProfMat');
    const mailEl = document.getElementById('tProfEmail');
    const domName = document.getElementById('teacherName')?.textContent || document.getElementById('teacherDisplayName')?.textContent || 'Enseignant';
    if (nameEl) nameEl.textContent = domName;
    try {
      const r = await fetch('api/profil.php', { credentials: 'same-origin', cache: 'no-store' });
      const j = await r.json();
      if (r.status === 401 || j.session_invalidated) {
        window.location.replace('connecter.html');
        return;
      }
      if (r.ok && j.success && j.profile) {
        if (j.csrf_token) teacherCsrfToken = j.csrf_token;
        const p = j.profile;
        const full = `${p.prenom || ''} ${p.nom || ''}`.trim() || domName;
        if (nameEl) nameEl.textContent = full;
        if (matEl) matEl.textContent = p.matricule_enseignant || p.username || '—';
        if (mailEl) mailEl.textContent = p.email || '—';
      }
    } catch {}
  };

  function initTopbarProfileDropdown() {
    const trigger = document.querySelector('.top-profile, .topbar .user');
    if (!trigger) return;

    // If page already defines its own #profileDropdown (Admin), keep it synced
    if (trigger.querySelector('#profileDropdown')) return;

    const role = document.body.dataset.role || 'etudiant';
    const roleLabel = role === 'enseignant' ? 'Espace Enseignant' : role === 'admin' ? 'Administration USTO' : 'Espace Étudiant';

    const chev = document.createElement('i');
    chev.className = 'fa-solid fa-chevron-down usto-prof-chev';
    trigger.appendChild(chev);

    const dd = document.createElement('div');
    dd.className = 'profile-dropdown';
    dd.id = 'profileDropdown';
    dd.innerHTML = `
      <div class="dropdown-user">
        <strong id="ustoDropdownName">${escHtml(role === 'enseignant' ? 'Enseignant' : 'Étudiant')}</strong>
        <small>${escHtml(roleLabel)}</small>
      </div>
      <button type="button" id="ustoDropdownSettings"><i class="fa-solid fa-gear"></i> Paramètres</button>
      <button type="button" class="logout-link" id="ustoDropdownLogout"><i class="fa-solid fa-right-from-bracket"></i> Déconnexion</button>
    `;
    trigger.appendChild(dd);

    const syncDropdownName = () => {
      const nameNode = trigger.querySelector('#topName, #teacherName, #teacherDisplayName');
      const target = dd.querySelector('#ustoDropdownName');
      if (nameNode && target && nameNode.textContent.trim()) {
        target.textContent = nameNode.textContent.trim();
      }
    };
    syncDropdownName();

    const nameSource = trigger.querySelector('#topName, #teacherName, #teacherDisplayName');
    if (nameSource) {
      new MutationObserver(syncDropdownName).observe(nameSource, { childList: true, characterData: true, subtree: true });
    }

    trigger.addEventListener('click', e => {
      if (e.target.closest('#profileDropdown')) return;
      e.stopPropagation();
      syncDropdownName();
      trigger.classList.toggle('open');
    });

    dd.querySelector('#ustoDropdownSettings').addEventListener('click', e => {
      e.stopPropagation();
      trigger.classList.remove('open');
      if (typeof window.showPage === 'function' && document.getElementById('profile')) {
        window.showPage('profile');
      } else {
        window.openTeacherSettingsModal();
      }
    });

    dd.querySelector('#ustoDropdownLogout').addEventListener('click', e => {
      e.stopPropagation();
      trigger.classList.remove('open');
      window.ustoConfirmLogout('logout.php');
    });

    document.addEventListener('click', e => {
      if (!trigger.contains(e.target)) trigger.classList.remove('open');
    });
  }

  document.addEventListener('click', e => {
    const logoutLink = e.target && e.target.closest ? e.target.closest('a[href$="logout.php"]') : null;
    if (!logoutLink) return;
    e.preventDefault();
    window.ustoConfirmLogout(logoutLink.getAttribute('href') || 'logout.php');
  });

  document.addEventListener('DOMContentLoaded', () => {
    ensureOverlays();
    initTopbarAndMobileDrawer();
    watchNotificationCounters();
  });
})();
