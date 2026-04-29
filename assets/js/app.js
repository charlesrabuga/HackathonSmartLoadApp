/* GRC TL-MS — app.js */

// ── Drag & drop upload zones ──────────────────────────
document.querySelectorAll('.upload-zone').forEach(zone => {
  const input = zone.querySelector('input[type=file]');
  const fname = zone.querySelector('.upload-fname');
  const sub   = zone.querySelector('.upload-sub');

  if (input) {
    input.addEventListener('change', () => {
      if (input.files.length && fname) {
        fname.textContent = '✓ ' + input.files[0].name;
        fname.style.display = 'block';
        if (sub) sub.style.display = 'none';
      }
    });
  }
  zone.addEventListener('dragover', e => { e.preventDefault(); zone.classList.add('dragover'); });
  zone.addEventListener('dragleave', () => zone.classList.remove('dragover'));
  zone.addEventListener('drop', e => {
    e.preventDefault(); zone.classList.remove('dragover');
    if (input && e.dataTransfer.files.length) {
      input.files = e.dataTransfer.files;
      input.dispatchEvent(new Event('change'));
    }
  });
});

// ── Alert auto-close ──────────────────────────────────
document.querySelectorAll('.alert-close').forEach(b => b.addEventListener('click', () => b.closest('.alert').remove()));
setTimeout(() => {
  document.querySelectorAll('.alert:not(.alert-danger)').forEach(a => { a.style.transition='opacity .5s'; a.style.opacity='0'; setTimeout(()=>a.remove(),500); });
}, 5000);

// ── Load bars ─────────────────────────────────────────
document.querySelectorAll('.lb-fill').forEach(b => {
  const pct = parseFloat(b.dataset.pct || 0);
  b.style.width = Math.min(pct,100)+'%';
  if (pct>=100) b.classList.add('over');
  else if (pct>=80) b.classList.add('warn');
});

// ── Table search ──────────────────────────────────────
function initSearch(inputId, tableId) {
  const inp = document.getElementById(inputId);
  const tbl = document.getElementById(tableId);
  if (!inp || !tbl) return;
  inp.addEventListener('input', () => {
    const q = inp.value.toLowerCase();
    tbl.querySelectorAll('tbody tr').forEach(tr => {
      tr.style.display = tr.textContent.toLowerCase().includes(q) ? '' : 'none';
    });
  });
}

// ── Assign button spinner ─────────────────────────────
function startAssign(btn) {
  btn.disabled = true;
  btn.innerHTML = '<span class="spinner"></span> Running algorithm…';
  btn.closest('form').submit();
}

// ── Print ─────────────────────────────────────────────
function printReport() { window.print(); }

// ── Init ──────────────────────────────────────────────
document.addEventListener('DOMContentLoaded', () => {
  initSearch('q', 'main-table');
});
