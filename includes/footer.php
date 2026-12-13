</main>
<footer class="footer mt-5 py-4"><div class="container d-flex flex-column flex-md-row justify-content-between gap-2"><span class="fw-semibold">SkillBridge — Jejaring Akademik Mahasiswa Polinela</span><span class="text-muted small">Tempat bertemu ide, karya, dan kolaborasi mahasiswa Politeknik Negeri Lampung.</span></div></footer>
<?php if (($active ?? '') === 'home'): ?>
<div class="modal fade sb-welcome-modal" id="skillBridgeGuide" tabindex="-1" aria-labelledby="skillBridgeGuideLabel" aria-hidden="true">
 <div class="modal-dialog modal-dialog-centered">
  <div class="modal-content">
   <div class="modal-header border-0 pb-0">
    <span class="welcome-kicker"><i class="bi bi-stars me-1"></i> SELAMAT DATANG DI SKILLBRIDGE</span>
    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
   </div>
   <div class="modal-body pt-2">
    <div class="welcome-illustration"><i class="bi bi-lightbulb"></i><span class="welcome-orbit orbit-one"></span><span class="welcome-orbit orbit-two"></span></div>
    <h2 id="skillBridgeGuideLabel">Satu ruang untuk ide dan kolaborasi.</h2>
    <p class="text-muted">SkillBridge membantu mahasiswa Politeknik Negeri Lampung menemukan karya, membangun koneksi, dan belajar bersama.</p>
    <div class="welcome-feature-list">
     <a href="publications.php"><span><i class="bi bi-journal-richtext"></i></span><span><b>Publikasi karya</b><small>Bagikan proyek, tulisan, dan hasil belajar.</small></span><i class="bi bi-arrow-up-right ms-auto"></i></a>
     <a href="communities.php"><span><i class="bi bi-people"></i></span><span><b>Komunitas</b><small>Temukan ruang diskusi sesuai minat.</small></span><i class="bi bi-arrow-up-right ms-auto"></i></a>
     <a href="people.php"><span><i class="bi bi-person-hearts"></i></span><span><b>Mahasiswa</b><small>Kenali rekan dan calon kolaborator.</small></span><i class="bi bi-arrow-up-right ms-auto"></i></a>
    </div>
   </div>
   <div class="modal-footer border-0 pt-0">
    <button type="button" class="btn btn-success w-100" data-bs-dismiss="modal">Mulai eksplorasi <i class="bi bi-arrow-right ms-1"></i></button>
   </div>
  </div>
 </div>
</div>
<?php endif; ?>
<button class="sb-back-top" type="button" aria-label="Kembali ke atas"><i class="bi bi-arrow-up"></i></button>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?= $rootPrefix ?>assets/js/app.js?v=<?= filemtime(__DIR__.'/../assets/js/app.js') ?>"></script>
</body></html>
