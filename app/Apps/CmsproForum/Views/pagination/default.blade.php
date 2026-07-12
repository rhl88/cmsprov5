@if ($paginator->hasPages())
    <nav class="forum-paginator">
        {{-- 上一页 --}}
        @if ($paginator->onFirstPage())
            <span class="page-item disabled">&laquo; 上一页</span>
        @else
            <a class="page-item" href="{{ $paginator->previousPageUrl() }}{{ $paginator->onFirstPage() ? '' : ('&' . http_build_query(request()->except('page'))) }}">&laquo; 上一页</a>
        @endif

        {{-- 页码 --}}
        @foreach ($elements as $element)
            {{-- 字符串（省略号） --}}
            @if (is_string($element))
                <span class="page-ellipsis">{{ $element }}</span>
            @else
                {{-- 数组（页码链接） --}}
                @foreach ($element as $page => $url)
                    @if ($page == $paginator->currentPage())
                        <span class="page-item active">{{ $page }}</span>
                    @else
                        <a class="page-item" href="{{ $url }}">{{ $page }}</a>
                    @endif
                @endforeach
            @endif
        @endforeach

        {{-- 下一页 --}}
        @if ($paginator->hasMorePages())
            <a class="page-item" href="{{ $paginator->nextPageUrl() }}">下一页 &raquo;</a>
        @else
            <span class="page-item disabled">下一页 &raquo;</span>
        @endif
    </nav>
@endif
