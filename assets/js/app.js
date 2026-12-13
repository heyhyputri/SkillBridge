document.addEventListener('DOMContentLoaded',()=>{document.querySelectorAll('[data-confirm]').forEach(el=>el.addEventListener('click',e=>{if(!confirm(el.dataset.confirm||'Yakin ingin melanjutkan?'))e.preventDefault()}));document.querySelectorAll('.js-search').forEach(input=>input.addEventListener('input',()=>{const target=document.querySelector(input.dataset.target);if(!target)return;const q=input.value.toLowerCase();target.querySelectorAll('[data-search-item]').forEach(item=>item.hidden=!item.innerText.toLowerCase().includes(q))}));});

document.addEventListener('click', function (event) {
  const button = event.target.closest('[data-toggle-password]');
  if (!button) return;
  const input = document.getElementById(button.getAttribute('data-toggle-password'));
  if (!input) return;
  const reveal = input.type === 'password';
  input.type = reveal ? 'text' : 'password';
  const icon = button.querySelector('i');
  if (icon) icon.className = reveal ? 'bi bi-eye-slash' : 'bi bi-eye';
  button.setAttribute('aria-label', reveal ? 'Sembunyikan password' : 'Tampilkan password');
});

/* Tombol kirim aktif setelah isian valid; hitung mundur kirim ulang kode */
document.addEventListener('DOMContentLoaded', function () {
  document.querySelectorAll('form[data-gate]').forEach(function (form) {
    var btn = form.querySelector('[data-gate-btn]');
    if (!btn) return;
    var sync = function () { btn.disabled = !form.checkValidity(); };
    form.addEventListener('input', sync);
    form.addEventListener('change', sync);
    sync();
    setTimeout(sync, 300); setTimeout(sync, 1200); // isian otomatis dari browser
  });
  document.querySelectorAll('[data-countdown]').forEach(function (btn) {
    var left = parseInt(btn.getAttribute('data-countdown'), 10) || 0;
    var timer = setInterval(function () {
      left -= 1;
      if (left <= 0) { clearInterval(timer); btn.disabled = false; btn.textContent = 'Kirim ulang kode'; return; }
      btn.textContent = 'Kirim ulang kode (' + left + ')';
    }, 1000);
  });
});

document.addEventListener('DOMContentLoaded', function () {
  const form = document.querySelector('[data-profile-form]');
  if (!form) return;

  const fileInput = document.getElementById('profilePhotoInput');
  const editor = document.getElementById('photoCropEditor');
  const stage = document.getElementById('photoCropStage');
  const image = document.getElementById('photoCropImage');
  const zoom = document.getElementById('photoZoom');
  const zoomValue = document.getElementById('photoZoomValue');
  const error = document.getElementById('photoCropError');
  const submitButton = form.querySelector('[type="submit"]');
  const allowedTypes = ['image/jpeg', 'image/png', 'image/webp'];
  const maxFileSize = 5 * 1024 * 1024;
  let objectUrl = null;
  let imageLoaded = false;
  let cropScale = 0;
  let cropX = 0;
  let cropY = 0;
  let cropStageWidth = 0;
  let cropStageHeight = 0;
  let dragStart = null;
  let cropSubmitted = false;

  function showError(message) {
    error.textContent = message;
    error.hidden = !message;
  }

  function cropBounds() {
    const width = stage.clientWidth;
    const height = stage.clientHeight;
    const scale = Math.max(width / image.naturalWidth, height / image.naturalHeight) * (Number(zoom.value) / 100);
    return {
      width,
      height,
      scale,
      imageWidth: image.naturalWidth * scale,
      imageHeight: image.naturalHeight * scale
    };
  }

  function renderCrop(keepCenter) {
    if (!imageLoaded) return;
    const previousScale = cropScale;
    const previousCenterX = previousScale ? (cropStageWidth / 2 - cropX) / previousScale : null;
    const previousCenterY = previousScale ? (cropStageHeight / 2 - cropY) / previousScale : null;
    const bounds = cropBounds();

    if (keepCenter && previousScale) {
      cropX = bounds.width / 2 - previousCenterX * bounds.scale;
      cropY = bounds.height / 2 - previousCenterY * bounds.scale;
    } else if (!previousScale) {
      cropX = (bounds.width - bounds.imageWidth) / 2;
      cropY = (bounds.height - bounds.imageHeight) / 2;
    }

    cropScale = bounds.scale;
    cropX = Math.min(0, Math.max(bounds.width - bounds.imageWidth, cropX));
    cropY = Math.min(0, Math.max(bounds.height - bounds.imageHeight, cropY));
    image.style.width = bounds.imageWidth + 'px';
    image.style.height = bounds.imageHeight + 'px';
    image.style.left = cropX + 'px';
    image.style.top = cropY + 'px';
    cropStageWidth = bounds.width;
    cropStageHeight = bounds.height;
  }

  function resetCropEditor() {
    imageLoaded = false;
    cropScale = 0;
    cropStageWidth = 0;
    cropStageHeight = 0;
    editor.hidden = true;
    if (objectUrl) URL.revokeObjectURL(objectUrl);
    objectUrl = null;
  }

  fileInput.addEventListener('change', function () {
    showError('');
    const file = fileInput.files && fileInput.files[0];
    if (!file) {
      resetCropEditor();
      return;
    }
    if ((file.type && !allowedTypes.includes(file.type)) || file.size > maxFileSize) {
      fileInput.value = '';
      resetCropEditor();
      showError(file.size > maxFileSize ? 'Ukuran foto maksimal 5 MB.' : 'Pilih foto berformat JPG, PNG, atau WEBP.');
      return;
    }

    resetCropEditor();
    editor.hidden = false;
    objectUrl = URL.createObjectURL(file);
    image.onload = function () {
      imageLoaded = true;
      zoom.value = '100';
      zoomValue.value = '100%';
      renderCrop(false);
    };
    image.onerror = function () {
      fileInput.value = '';
      resetCropEditor();
      showError('Foto tidak dapat dibuka. Coba pilih file gambar lain.');
    };
    image.src = objectUrl;
  });

  zoom.addEventListener('input', function () {
    zoomValue.value = zoom.value + '%';
    renderCrop(true);
  });

  stage.addEventListener('pointerdown', function (event) {
    if (!imageLoaded || (event.button !== undefined && event.button !== 0)) return;
    dragStart = { pointerX: event.clientX, pointerY: event.clientY, cropX, cropY };
    stage.setPointerCapture(event.pointerId);
    stage.classList.add('is-dragging');
    event.preventDefault();
  });

  stage.addEventListener('pointermove', function (event) {
    if (!dragStart) return;
    const bounds = cropBounds();
    cropX = Math.min(0, Math.max(bounds.width - bounds.imageWidth, dragStart.cropX + event.clientX - dragStart.pointerX));
    cropY = Math.min(0, Math.max(bounds.height - bounds.imageHeight, dragStart.cropY + event.clientY - dragStart.pointerY));
    image.style.left = cropX + 'px';
    image.style.top = cropY + 'px';
  });

  function endDrag() {
    dragStart = null;
    stage.classList.remove('is-dragging');
  }
  stage.addEventListener('pointerup', endDrag);
  stage.addEventListener('pointercancel', endDrag);

  stage.addEventListener('keydown', function (event) {
    if (!imageLoaded || !['ArrowUp', 'ArrowDown', 'ArrowLeft', 'ArrowRight'].includes(event.key)) return;
    event.preventDefault();
    const step = event.shiftKey ? 15 : 5;
    if (event.key === 'ArrowLeft') cropX += step;
    if (event.key === 'ArrowRight') cropX -= step;
    if (event.key === 'ArrowUp') cropY += step;
    if (event.key === 'ArrowDown') cropY -= step;
    renderCrop(false);
  });

  window.addEventListener('resize', function () {
    if (imageLoaded) renderCrop(true);
  });

  form.addEventListener('submit', function (event) {
    if (cropSubmitted || !fileInput.files || !fileInput.files.length) return;
    event.preventDefault();
    if (!imageLoaded) {
      showError('Pratinjau foto belum siap. Tunggu sebentar lalu coba lagi.');
      return;
    }
    if (typeof DataTransfer === 'undefined') {
      showError('Browser ini belum mendukung pemotongan foto. Gunakan browser versi terbaru.');
      return;
    }

    submitButton.disabled = true;
    submitButton.dataset.originalText = submitButton.innerHTML;
    submitButton.innerHTML = '<span class="spinner-border spinner-border-sm me-2" aria-hidden="true"></span>Menyiapkan foto...';

    const sourceSize = stage.clientWidth / cropScale;
    const sourceX = Math.min(image.naturalWidth - sourceSize, Math.max(0, -cropX / cropScale));
    const sourceY = Math.min(image.naturalHeight - sourceSize, Math.max(0, -cropY / cropScale));
    const canvas = document.createElement('canvas');
    canvas.width = 512;
    canvas.height = 512;
    if (typeof canvas.toBlob !== 'function') {
      showError('Browser ini belum mendukung pemotongan foto. Gunakan browser versi terbaru.');
      submitButton.disabled = false;
      submitButton.innerHTML = submitButton.dataset.originalText;
      return;
    }
    const context = canvas.getContext('2d');
    if (!context) {
      showError('Tidak dapat menyiapkan potongan foto di browser ini.');
      submitButton.disabled = false;
      submitButton.innerHTML = submitButton.dataset.originalText;
      return;
    }
    context.imageSmoothingQuality = 'high';
    context.fillStyle = '#fff';
    context.fillRect(0, 0, canvas.width, canvas.height);
    context.drawImage(image, sourceX, sourceY, sourceSize, sourceSize, 0, 0, canvas.width, canvas.height);
    canvas.toBlob(function (blob) {
      if (!blob) {
        showError('Foto gagal diproses. Coba pilih foto lain.');
        submitButton.disabled = false;
        submitButton.innerHTML = submitButton.dataset.originalText;
        return;
      }
      try {
        const transfer = new DataTransfer();
        transfer.items.add(new File([blob], 'profile-photo.jpg', { type: 'image/jpeg' }));
        fileInput.files = transfer.files;
        cropSubmitted = true;
        HTMLFormElement.prototype.submit.call(form);
      } catch (cropError) {
        showError('Browser tidak dapat mengirim hasil potong. Gunakan browser versi terbaru.');
        submitButton.disabled = false;
        submitButton.innerHTML = submitButton.dataset.originalText;
      }
    }, 'image/jpeg', 0.9);
  });
});


/* Guided first visit and lightweight page interactions */
document.addEventListener('DOMContentLoaded', function () {
  const guide = document.getElementById('skillBridgeGuide');
  if (guide && window.bootstrap) {
    let seen = false;
    try { seen = sessionStorage.getItem('sb-guide-seen') === '1'; } catch (e) {}
    if (!seen) {
      window.setTimeout(function () {
        const modal = bootstrap.Modal.getOrCreateInstance(guide);
        modal.show();
        try { sessionStorage.setItem('sb-guide-seen', '1'); } catch (e) {}
      }, 850);
    }
  }

  const backTop = document.querySelector('.sb-back-top');
  if (backTop) {
    const syncBackTop = function () { backTop.classList.toggle('is-visible', window.scrollY > 420); };
    window.addEventListener('scroll', syncBackTop, { passive: true });
    syncBackTop();
    backTop.addEventListener('click', function () { window.scrollTo({ top: 0, behavior: 'smooth' }); });
  }

  const revealTargets = document.querySelectorAll('.stat-card, .knowledge-featured, .knowledge-compact, .community-panel, .new-faces-panel');
  if ('IntersectionObserver' in window) {
    const observer = new IntersectionObserver(function (entries, obs) {
      entries.forEach(function (entry) {
        if (entry.isIntersecting) {
          entry.target.classList.add('sb-reveal', 'is-visible');
          obs.unobserve(entry.target);
        }
      });
    }, { threshold: 0.08 });
    revealTargets.forEach(function (el) { el.classList.add('sb-reveal'); observer.observe(el); });
  }
});
