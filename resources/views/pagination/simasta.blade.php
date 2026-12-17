{{-- Pagination SIMASTA: mandiri (tidak butuh Tailwind/Bootstrap), dipakai sebagai default oleh AppServiceProvider. --}}
@if ($paginator->hasPages())
    @once
        <style>
            .spg{display:flex;align-items:center;gap:4px;flex-wrap:wrap;margin:0;padding:0;list-style:none}
            .spg a,.spg span{min-width:32px;height:32px;padding:0 9px;display:inline-flex;align-items:center;justify-content:center;gap:4px;border-radius:9px;border:1px solid #dfe7f1;background:#fff;color:#1e4f86;font-size:12px;font-weight:700;text-decoration:none;line-height:1;box-sizing:border-box}
            .spg a:hover{border-color:#9dbbe0;background:#f3f8ff}
            .spg .is-active span{background:#2563eb;border-color:#2563eb;color:#fff}
            .spg .is-disabled span{color:#b3c0cf;background:#f7f9fc}
            .spg .is-dots span{border:0;background:none;min-width:20px;padding:0;color:#94a3b8}
            .spg i{font-size:12px}
            .spg b{font-weight:inherit}
            @media(max-width:520px){.spg .spg-text{display:none}.spg a,.spg span{min-width:30px;height:30px;padding:0 7px}}
        </style>
    @endonce
    <nav aria-label="Navigasi halaman">
        <ul class="spg">
            @if ($paginator->onFirstPage())
                <li class="is-disabled" aria-disabled="true"><span><i class="bi bi-chevron-left"></i><b class="spg-text">Sebelumnya</b></span></li>
            @else
                <li><a href="{{ $paginator->previousPageUrl() }}" rel="prev"><i class="bi bi-chevron-left"></i><b class="spg-text">Sebelumnya</b></a></li>
            @endif

            @isset($elements)
                @foreach ($elements as $element)
                    @if (is_string($element))
                        <li class="is-dots" aria-disabled="true"><span>{{ $element }}</span></li>
                    @endif
                    @if (is_array($element))
                        @foreach ($element as $page => $url)
                            @if ($page == $paginator->currentPage())
                                <li class="is-active" aria-current="page"><span>{{ $page }}</span></li>
                            @else
                                <li><a href="{{ $url }}">{{ $page }}</a></li>
                            @endif
                        @endforeach
                    @endif
                @endforeach
            @endisset

            @if ($paginator->hasMorePages())
                <li><a href="{{ $paginator->nextPageUrl() }}" rel="next"><b class="spg-text">Berikutnya</b><i class="bi bi-chevron-right"></i></a></li>
            @else
                <li class="is-disabled" aria-disabled="true"><span><b class="spg-text">Berikutnya</b><i class="bi bi-chevron-right"></i></span></li>
            @endif
        </ul>
    </nav>
@endif
