</main>

<footer class="footer-futsal text-center py-4 mt-auto">
  <div class="fw-semibold text-white-50 mb-1"><i class="bi bi-dribbble"></i> Futsal Rental</div>
  <small>
    <i class="bi bi-clock"></i> Buka <?= sprintf('%02d:00', JAM_BUKA) ?> - <?= sprintf('%02d:00', JAM_TUTUP) ?> WIB
    &nbsp;&middot;&nbsp; &copy; <?= date('Y') ?>
  </small>
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
// Tabel jadi kartu di layar kecil: isi atribut data-label dari judul kolom
document.querySelectorAll('table.tabel-stack').forEach(function (t) {
  var h = Array.prototype.map.call(t.querySelectorAll('thead th'), function (x) { return x.textContent.trim(); });
  t.querySelectorAll('tbody tr').forEach(function (r) {
    Array.prototype.forEach.call(r.children, function (c, i) {
      c.setAttribute('data-label', h[i] || '');
      if (c.hasAttribute('colspan')) return;
      // Bungkus isi sel agar tetap satu blok saat tabel jadi kartu
      var w = document.createElement('span');
      w.className = 'isi';
      while (c.firstChild) w.appendChild(c.firstChild);
      c.appendChild(w);
    });
  });
});
</script>
</body>
</html>
