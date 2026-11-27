@if (session('success'))
    <div class="alert alert-success d-flex align-items-center justify-content-between mb-5" role="alert" data-auto-dismiss="4000">
        <div class="d-flex align-items-center">
            <i class="bi bi-check-circle-fill fs-3 me-3"></i>
            <span class="fw-semibold">{{ session('success') }}</span>
        </div>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
    </div>
@endif

@if (session('info'))
    <div class="alert alert-info d-flex align-items-center justify-content-between mb-5" role="alert">
        <div class="d-flex align-items-center">
            <i class="bi bi-info-circle-fill fs-3 me-3"></i>
            <span class="fw-semibold">{{ session('info') }}</span>
        </div>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
    </div>
@endif

@if (session('warning'))
    <div class="alert alert-warning d-flex align-items-center justify-content-between mb-5" role="alert">
        <div class="d-flex align-items-center">
            <i class="bi bi-exclamation-triangle-fill fs-3 me-3"></i>
            <span class="fw-semibold">{{ session('warning') }}</span>
        </div>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
    </div>
@endif

@if (session('error'))
    <div class="alert alert-danger d-flex align-items-center justify-content-between mb-5" role="alert">
        <div class="d-flex align-items-center">
            <i class="bi bi-x-circle-fill fs-3 me-3"></i>
            <span class="fw-semibold">{{ session('error') }}</span>
        </div>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
    </div>
@endif

@if ($errors->any())
    <div class="alert alert-danger d-flex align-items-start mb-5" role="alert">
        <i class="bi bi-exclamation-triangle-fill fs-3 me-3"></i>
        <div class="flex-grow-1">
            <div class="fw-bold mb-1">Periksa kembali data yang diisi:</div>
            <ul class="mb-0 ps-4">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
        <button type="button" class="btn-close ms-2" data-bs-dismiss="alert" aria-label="Tutup"></button>
    </div>
@endif
