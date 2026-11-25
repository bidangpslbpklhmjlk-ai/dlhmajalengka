@if($paginator->hasPages())
    @php
        $cur = $paginator->currentPage();
        $last = $paginator->lastPage();
        $start = max(1, $cur - 2);
        $end = min($last, $cur + 2);
    @endphp
    <nav class="nw-pagination" aria-label="Navigasi halaman">
        @if($paginator->onFirstPage())
            <span class="disabled">&laquo;</span>
        @else
            <a href="{{ $paginator->previousPageUrl() }}" aria-label="Sebelumnya">&laquo;</a>
        @endif

        @if($start > 1)
            <a href="{{ $paginator->url(1) }}">1</a>
            @if($start > 2)<span class="dots">&hellip;</span>@endif
        @endif

        @for($i = $start; $i <= $end; $i++)
            @if($i === $cur)
                <span class="active">{{ $i }}</span>
            @else
                <a href="{{ $paginator->url($i) }}">{{ $i }}</a>
            @endif
        @endfor

        @if($end < $last)
            @if($end < $last - 1)<span class="dots">&hellip;</span>@endif
            <a href="{{ $paginator->url($last) }}">{{ $last }}</a>
        @endif

        @if($paginator->hasMorePages())
            <a href="{{ $paginator->nextPageUrl() }}" aria-label="Berikutnya">&raquo;</a>
        @else
            <span class="disabled">&raquo;</span>
        @endif
    </nav>
@endif
