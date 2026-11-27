@if ($paginator->hasPages())
    <nav role="navigation" aria-label="Navigasi Halaman">
        <ul class="pagination pagination-sm mb-0">
            @if ($paginator->lastPage() > 2)
                <li class="page-item {{ $paginator->onFirstPage() ? 'disabled' : '' }}">
                    @if ($paginator->onFirstPage())
                        <span class="page-link" aria-hidden="true"><i class="bi bi-chevron-double-left"></i></span>
                    @else
                        <a class="page-link" href="{{ $paginator->url(1) }}" aria-label="Halaman Pertama" title="Halaman Pertama">
                            <i class="bi bi-chevron-double-left"></i>
                        </a>
                    @endif
                </li>
            @endif

            <li class="page-item {{ $paginator->onFirstPage() ? 'disabled' : '' }}">
                @if ($paginator->onFirstPage())
                    <span class="page-link" aria-hidden="true"><i class="bi bi-chevron-left"></i></span>
                @else
                    <a class="page-link" href="{{ $paginator->previousPageUrl() }}" rel="prev" aria-label="Sebelumnya" title="Sebelumnya">
                        <i class="bi bi-chevron-left"></i>
                    </a>
                @endif
            </li>

            <li class="page-item disabled">
                <span class="page-link">Hal {{ $paginator->currentPage() }} / {{ $paginator->lastPage() }}</span>
            </li>

            <li class="page-item {{ $paginator->hasMorePages() ? '' : 'disabled' }}">
                @if ($paginator->hasMorePages())
                    <a class="page-link" href="{{ $paginator->nextPageUrl() }}" rel="next" aria-label="Selanjutnya" title="Selanjutnya">
                        <i class="bi bi-chevron-right"></i>
                    </a>
                @else
                    <span class="page-link" aria-hidden="true"><i class="bi bi-chevron-right"></i></span>
                @endif
            </li>

            @if ($paginator->lastPage() > 2)
                <li class="page-item {{ $paginator->hasMorePages() ? '' : 'disabled' }}">
                    @if ($paginator->hasMorePages())
                        <a class="page-link" href="{{ $paginator->url($paginator->lastPage()) }}" aria-label="Halaman Terakhir" title="Halaman Terakhir">
                            <i class="bi bi-chevron-double-right"></i>
                        </a>
                    @else
                        <span class="page-link" aria-hidden="true"><i class="bi bi-chevron-double-right"></i></span>
                    @endif
                </li>
            @endif
        </ul>
    </nav>
@endif
