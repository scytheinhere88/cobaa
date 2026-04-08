/**
 * DORVE Admin Panel — Scripts v4
 */
document.addEventListener('DOMContentLoaded', function () {

  /* ── Sidebar toggle ─────────────────────────────────────── */
  const toggle  = document.getElementById('mobileToggle');
  const sidebar = document.getElementById('adminSidebar');
  const overlay = document.getElementById('sidebarOverlay');

  function openSidebar()  { sidebar?.classList.add('mobile-open'); overlay?.classList.add('mobile-open'); toggle?.classList.add('is-open'); document.body.style.overflow='hidden'; }
  function closeSidebar() { sidebar?.classList.remove('mobile-open'); overlay?.classList.remove('mobile-open'); toggle?.classList.remove('is-open'); document.body.style.overflow=''; }

  toggle?.addEventListener('click', () => sidebar?.classList.contains('mobile-open') ? closeSidebar() : openSidebar());
  overlay?.addEventListener('click', closeSidebar);
  document.querySelectorAll('.nav-item').forEach(i => i.addEventListener('click', () => { if (window.innerWidth <= 768) closeSidebar(); }));

  /* ── Swipe ──────────────────────────────────────────────── */
  let sx=0, sy=0, sw=false;
  document.addEventListener('touchstart', e => { sx=e.touches[0].clientX; sy=e.touches[0].clientY; sw=false; }, {passive:true});
  document.addEventListener('touchmove',  e => { if(!sw){const dx=e.touches[0].clientX-sx,dy=e.touches[0].clientY-sy;if(Math.abs(dx)>Math.abs(dy)+5)sw=true;} }, {passive:true});
  document.addEventListener('touchend',   e => {
    if(!sw) return;
    const dx = e.changedTouches[0].clientX - sx;
    if (dx > 65 && sx < 30 && window.innerWidth<=768) openSidebar();
    if (dx < -65 && window.innerWidth<=768) closeSidebar();
  }, {passive:true});

  /* ── Scroll active nav into view ────────────────────────── */
  const active = document.querySelector('.nav-item.active');
  if (active) setTimeout(() => active.scrollIntoView({block:'nearest',behavior:'smooth'}), 300);

  /* ── Fix logo display ───────────────────────────────────── */
  const logoImg = document.getElementById('logoImg');
  if (logoImg) {
    logoImg.onerror = function() {
      this.style.display = 'none';
      const mark = document.getElementById('logoMark');
      if (mark) mark.style.display = 'flex';
    };
    // Also check if image loaded empty
    if (logoImg.naturalWidth === 0 && logoImg.complete) {
      logoImg.onerror();
    }
  }

  /* ── Auto-dismiss alerts ─────────────────────────────────── */
  document.querySelectorAll('.alert').forEach(a => {
    setTimeout(() => { a.style.opacity='0'; a.style.transition='opacity .3s'; setTimeout(()=>a.remove(),320); }, 5500);
  });

  /* ── Confirm delete ─────────────────────────────────────── */
  document.querySelectorAll('[data-confirm-delete]').forEach(btn => {
    btn.addEventListener('click', e => { if(!confirm(btn.dataset.confirmDelete||'Hapus item ini?')) e.preventDefault(); });
  });

  /* ── Image preview ──────────────────────────────────────── */
  document.querySelectorAll('input[type="file"][accept*="image"]').forEach(input => {
    input.addEventListener('change', e => {
      const container = input.closest('.form-group')?.querySelector('.image-preview');
      if (!container) return;
      container.innerHTML='';
      Array.from(e.target.files).forEach(file => {
        if (!file.type.startsWith('image/')) return;
        const r=new FileReader();
        r.onload=ev=>{const w=document.createElement('div');w.className='image-item';w.innerHTML=`<img src="${ev.target.result}" alt="">`;container.appendChild(w);};
        r.readAsDataURL(file);
      });
    });
  });

  /* ── Slug auto-gen ─────────────────────────────────────── */
  const nameInput = document.querySelector('input[name="name"]');
  const slugInput = document.querySelector('input[name="slug"]');
  if (nameInput && slugInput && !slugInput.value) {
    nameInput.addEventListener('input', () => {
      slugInput.value = nameInput.value.toLowerCase().trim()
        .replace(/[^a-z0-9\s-]/g,'').replace(/\s+/g,'-').replace(/-+/g,'-');
    });
  }

  /* ── Modal helpers ─────────────────────────────────────── */
  document.querySelectorAll('[data-modal-open]').forEach(btn => {
    btn.addEventListener('click', () => document.getElementById(btn.dataset.modalOpen)?.classList.add('open'));
  });
  document.querySelectorAll('[data-modal-close],.modal-close').forEach(btn => {
    btn.addEventListener('click', () => btn.closest('.modal-overlay,.modal')?.classList.remove('open'));
  });
  document.querySelectorAll('.modal-overlay,.modal').forEach(m => {
    m.addEventListener('click', e => { if (e.target===m) m.classList.remove('open'); });
  });

  /* ── ESC ─────────────────────────────────────────────────── */
  document.addEventListener('keydown', e => {
    if (e.key==='Escape') { closeSidebar(); document.querySelectorAll('.modal-overlay.open,.modal.open').forEach(m=>m.classList.remove('open')); }
  });

  /* ── Table search ────────────────────────────────────────── */
  document.querySelectorAll('[data-search-target]').forEach(input => {
    let timer;
    input.addEventListener('input', () => {
      clearTimeout(timer);
      timer = setTimeout(() => {
        const t = document.getElementById(input.dataset.searchTarget);
        if (!t) return;
        const q = input.value.toLowerCase();
        t.querySelectorAll('tbody tr').forEach(row => { row.style.display = row.textContent.toLowerCase().includes(q) ? '' : 'none'; });
      }, 250);
    });
  });

  /* ── Aggressive inline color fix ────────────────────────── */
  fixColors();
  // Re-run after any dynamic content loads
  setTimeout(fixColors, 800);
  setTimeout(fixColors, 2000);
});

function fixColors() {
  const DARK = '#1a1a2e';
  const GOLD  = '#b8966e';
  const GOLDS = '#9a7a58';
  const BLUES = [
    '#3B82F6','#2563EB','#1D4ED8','#60A5FA',
    '#3b82f6','#2563eb','#1d4ed8',
    '#667EEA','#764BA2','#667eea','#764ba2',
    '#6366F1','#6366f1','#4F46E5','#4f46e5',
  ];

  document.querySelectorAll('[style]').forEach(el => {
    let s = el.getAttribute('style');
    if (!s) return;
    let orig = s;

    BLUES.forEach(b => {
      const esc = b.replace(/[#()]/g, c => '\\' + c);
      // background
      s = s.replace(new RegExp('background(?:-color)?:\\s*' + esc, 'gi'), 'background:' + DARK);
      // gradient backgrounds
      if (s.includes(b)) {
        s = s.replace(new RegExp(esc, 'gi'), DARK);
      }
      // border-left solid
      s = s.replace(new RegExp('border-left:\\s*4px solid ' + esc, 'gi'), 'border-left:3px solid ' + GOLD);
      s = s.replace(new RegExp('border-color:\\s*' + esc, 'gi'), 'border-color:' + GOLD);
    });

    // Fix light blue backgrounds
    s = s.replace(/background(?:-color)?:\s*#DBEAFE/gi, 'background:#fffbf5');
    s = s.replace(/background(?:-color)?:\s*#EFF6FF/gi, 'background:#fffbf5');
    s = s.replace(/background(?:-color)?:\s*#EEF2FF/gi, 'background:#fffbf5');
    s = s.replace(/background(?:-color)?:\s*#E0E7FF/gi, 'background:#fffbf5');

    if (s !== orig) el.setAttribute('style', s);
  });

  // Fix filter tabs with blue background inline
  document.querySelectorAll('.filter-tab, .order-tab, .gender-tab, .tab-btn').forEach(tab => {
    let s = tab.getAttribute('style') || '';
    if (s.includes('#3B82F6') || s.includes('#667EEA') || s.includes('gradient')) {
      tab.setAttribute('style', s.replace(/background[^;]+;?/gi, '') + ';background:transparent!important');
    }
  });

  // Fix stat-value color (number displays)
  document.querySelectorAll('.stat-value, .stat-value *').forEach(el => {
    let s = el.getAttribute('style') || '';
    if (s.includes('#3B82F6') || s.includes('#667EEA')) {
      el.setAttribute('style', s.replace(/color:[^;]+;?/gi, '') + ';color:#1a1a2e!important');
    }
    // Also force via direct style if no inline style
    if (!s) el.style.color = '#1a1a2e';
  });
}

/* ── Globals ─────────────────────────────────────────────────── */
function showLoading(btn) { btn.disabled=true; btn._orig=btn.innerHTML; btn.innerHTML='<span class="loading"></span> Loading...'; }
function hideLoading(btn) { btn.disabled=false; btn.innerHTML=btn._orig||'Submit'; }
function copyToClipboard(text,msg) { navigator.clipboard?.writeText(text).then(()=>showToast(msg||'✓ Disalin!','success')); }
function formatNumber(n) { return n.toString().replace(/\B(?=(\d{3})+(?!\d))/g,'.'); }

/* ── Stats card gradient fix ────────────────────────────────── */
function fixStatCards() {
  // Find all stat-card-like divs with colorful backgrounds
  document.querySelectorAll('.stats-grid > div, .stats-grid .stat-card').forEach(card => {
    const s = card.getAttribute('style') || '';
    if (!s.includes('linear-gradient') && !s.includes('background')) return;

    // Check if it's a colorful gradient (not the dark ones we want to keep)
    const keepPatterns = ['#0f172a','#1a1a2e','#16213e','#1e293b'];
    const isKeep = keepPatterns.some(p => s.toLowerCase().includes(p.toLowerCase()));
    if (isKeep) return;

    // Remove colorful gradient background
    const cleaned = s
      .replace(/background(?:-color)?:[^;]+;?/gi, '')
      .replace(/box-shadow:[^;]+;?/gi, '')
      .replace(/color:[^;]+;?/gi, '');
    card.setAttribute('style', cleaned);
    card.style.background = '#ffffff';
    card.style.color = '#1a1a2e';
    card.style.border = '1px solid #e8ecf0';
    card.style.boxShadow = '0 1px 3px rgba(0,0,0,.08)';

    // Fix child text colors
    card.querySelectorAll('*').forEach(child => {
      const cs = child.getAttribute('style') || '';
      if (cs.includes('color:') || cs.includes('color :')) {
        // Only fix white/light colors that won't be readable on white bg
        const csFixed = cs.replace(/color:\s*(white|#fff|#ffffff|rgba\(255[^)]*\))[^;]*;?/gi, '');
        child.setAttribute('style', csFixed);
        child.style.color = '';
      }
      if (cs.includes('opacity: 0')) {
        child.style.opacity = '1';
      }
    });
  });
}

document.addEventListener('DOMContentLoaded', () => {
  fixStatCards();
  setTimeout(fixStatCards, 500);
  setTimeout(fixColors, 300);
  setTimeout(fixColors, 1000);
});
