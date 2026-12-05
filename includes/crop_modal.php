<div
  id="cropModalBackdrop"
  class="np-modal-backdrop"
  role="dialog"
  aria-modal="true"
  aria-labelledby="cropModalTitle"
  hidden
>
  <div class="np-modal-dialog crop-modal-dialog" data-lenis-prevent>
    <div class="np-modal-header">
      <h2 id="cropModalTitle" class="np-modal-title">Atur &amp; Potong Foto Profil</h2>
      <button type="button" id="cropModalClose" class="np-modal-close" aria-label="Batalkan pemotongan foto">
        Tutup
      </button>
    </div>
    <div class="np-modal-body crop-modal-body">
      <p class="crop-hint">
        Geser foto untuk mengatur posisi wajah di tengah lingkaran, lalu gunakan penggeser zoom di bawah.
      </p>

      <div class="crop-stage-wrap">
        <canvas
          id="cropCanvas"
          width="280"
          height="280"
          class="crop-canvas"
          tabindex="0"
          aria-label="Area pemotongan foto profil. Seret dengan mouse, sentuh, atau gunakan tombol panah untuk menggeser."
        ></canvas>
      </div>

      <div class="crop-controls">
        <div class="crop-zoom-header">
          <label for="cropZoomRange" class="field-label" style="margin-bottom:0;">Perbesar (Zoom)</label>
          <span id="cropZoomValue" class="crop-zoom-value">100%</span>
        </div>
        <input
          type="range"
          id="cropZoomRange"
          min="1"
          max="3"
          step="0.02"
          value="1"
          class="crop-zoom-range"
        >
      </div>

      <div class="crop-actions">
        <button type="button" id="cropApplyBtn" class="btn-sogan">Gunakan Foto Ini</button>
        <button type="button" id="cropResetBtn" class="btn-outline-nila">Reset Posisi</button>
        <button type="button" id="cropCancelBtn" class="btn-link-editorial">Batal</button>
      </div>
    </div>
  </div>
</div>
