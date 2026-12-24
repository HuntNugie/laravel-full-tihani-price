<div class="modal fade" id="tpConfirmModal" tabindex="-1" aria-labelledby="tpConfirmModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header border-bottom">
                <h2 class="modal-title fs-6 fw-bold" id="tpConfirmModalLabel" data-confirm-modal-title>Konfirmasi Tindakan</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body">
                <p class="mb-0 text-secondary" data-confirm-modal-message>Apakah Anda yakin ingin melanjutkan?</p>
            </div>
            <div class="modal-footer border-top">
                <button type="button" class="btn tp-btn-outline-navy" data-bs-dismiss="modal">Batal</button>
                <form method="POST" action="#" data-confirm-modal-form>
                    @csrf
                    <input type="hidden" name="_method" value="DELETE" data-confirm-modal-method>
                    <button type="submit" class="btn btn-danger fw-semibold" data-confirm-modal-submit>Hapus</button>
                </form>
            </div>
        </div>
    </div>
</div>
