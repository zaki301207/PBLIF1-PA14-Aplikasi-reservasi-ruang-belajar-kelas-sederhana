  </main>
</div>
<script>
const qInput = document.getElementById('q');
if (qInput) {
  qInput.addEventListener('input', function () {
    const s = this.value.toLowerCase();
    document.querySelectorAll('[data-s]').forEach(el => {
      el.hidden = !el.dataset.s.includes(s);
    });
  });
}

const toastEl = document.getElementById('toast');
if (toastEl) {
  setTimeout(() => { toastEl.remove(); }, 3000);
}

function zoomImg(src, caption) {
  const o = document.createElement('div');
  o.className = 'zm';
  const img = document.createElement('img');
  img.src = src;
  img.alt = caption || 'Foto ruang';
  const span = document.createElement('span');
  span.textContent = caption || '';
  o.appendChild(img);
  o.appendChild(span);
  const close = () => { o.remove(); document.removeEventListener('keydown', onKey); };
  const onKey = e => { if (e.key === 'Escape') close(); };
  o.onclick = close;
  document.addEventListener('keydown', onKey);
  document.body.appendChild(o);
}

function confirmLogout() {
  if (confirm('Anda akan keluar dari akun ini. Lanjutkan?')) {
    window.location.href = 'logout.php';
  }
}
</script>
</body>
</html>
