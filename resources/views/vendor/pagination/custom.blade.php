@if ($paginator->hasPages())
    <nav role="navigation" aria-label="Pagination Navigation" class="custom-pagination-container" style="display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 14px; padding: 14px 0; margin-top: 15px; border-top: 1px solid var(--border, #e2e8f0); width: 100%; box-sizing: border-box;">
        
        {{-- Results Summary --}}
        <div style="font-size: 14px; color: var(--text-muted, #64748b);">
            Showing
            @if ($paginator->firstItem())
                <span style="font-weight: 700; color: var(--text-dark, #0f172a);">{{ $paginator->firstItem() }}</span>
                to
                <span style="font-weight: 700; color: var(--text-dark, #0f172a);">{{ $paginator->lastItem() }}</span>
            @else
                <span style="font-weight: 700; color: var(--text-dark, #0f172a);">{{ $paginator->count() }}</span>
            @endif
            of
            <span style="font-weight: 700; color: var(--text-dark, #0f172a);">{{ $paginator->total() }}</span>
            results
        </div>

        {{-- Page Navigation Controls --}}
        <div style="display: inline-flex; align-items: center; gap: 6px;">
            
            {{-- Previous Page Link --}}
            @if ($paginator->onFirstPage())
                <span aria-disabled="true" aria-label="{{ __('pagination.previous') }}" style="display: inline-flex; align-items: center; justify-content: center; width: 34px; height: 34px; border-radius: 8px; border: 1px solid var(--border, #e2e8f0); background: transparent; color: var(--text-muted, #94a3b8); opacity: 0.45; cursor: not-allowed;">
                    <svg style="width: 14px; height: 14px; max-width: 14px; max-height: 14px; stroke: currentColor; fill: none; stroke-width: 2.2; display: inline-block;" viewBox="0 0 24 24">
                        <polyline points="15 18 9 12 15 6"></polyline>
                    </svg>
                </span>
            @else
                <a href="{{ $paginator->previousPageUrl() }}" rel="prev" aria-label="{{ __('pagination.previous') }}" style="display: inline-flex; align-items: center; justify-content: center; width: 34px; height: 34px; border-radius: 8px; border: 1px solid var(--border, #e2e8f0); background: var(--white, #ffffff); color: var(--text-dark, #0f172a); text-decoration: none; cursor: pointer; transition: all 0.2s;">
                    <svg style="width: 14px; height: 14px; max-width: 14px; max-height: 14px; stroke: currentColor; fill: none; stroke-width: 2.2; display: inline-block;" viewBox="0 0 24 24">
                        <polyline points="15 18 9 12 15 6"></polyline>
                    </svg>
                </a>
            @endif

            {{-- Numeric Page Links --}}
            @foreach ($elements as $element)
                {{-- Three Dots Separator --}}
                @if (is_string($element))
                    <span style="display: inline-flex; align-items: center; justify-content: center; width: 34px; height: 34px; color: var(--text-muted, #94a3b8); font-size: 14px;">{{ $element }}</span>
                @endif

                {{-- Array Of Links --}}
                @if (is_array($element))
                    @foreach ($element as $page => $url)
                        @if ($page == $paginator->currentPage())
                            <span aria-current="page" style="display: inline-flex; align-items: center; justify-content: center; width: 34px; height: 34px; border-radius: 8px; background: #2563eb; color: #ffffff; font-weight: 700; font-size: 14px; border: 1px solid #2563eb;">
                                {{ $page }}
                            </span>
                        @else
                            <a href="{{ $url }}" style="display: inline-flex; align-items: center; justify-content: center; width: 34px; height: 34px; border-radius: 8px; border: 1px solid var(--border, #e2e8f0); background: var(--white, #ffffff); color: var(--text-dark, #0f172a); text-decoration: none; font-weight: 600; font-size: 14px; transition: all 0.2s;">
                                {{ $page }}
                            </a>
                        @endif
                    @endforeach
                @endif
            @endforeach

            {{-- Next Page Link --}}
            @if ($paginator->hasMorePages())
                <a href="{{ $paginator->nextPageUrl() }}" rel="next" aria-label="{{ __('pagination.next') }}" style="display: inline-flex; align-items: center; justify-content: center; width: 34px; height: 34px; border-radius: 8px; border: 1px solid var(--border, #e2e8f0); background: var(--white, #ffffff); color: var(--text-dark, #0f172a); text-decoration: none; cursor: pointer; transition: all 0.2s;">
                    <svg style="width: 14px; height: 14px; max-width: 14px; max-height: 14px; stroke: currentColor; fill: none; stroke-width: 2.2; display: inline-block;" viewBox="0 0 24 24">
                        <polyline points="9 18 15 12 9 6"></polyline>
                    </svg>
                </a>
            @else
                <span aria-disabled="true" aria-label="{{ __('pagination.next') }}" style="display: inline-flex; align-items: center; justify-content: center; width: 34px; height: 34px; border-radius: 8px; border: 1px solid var(--border, #e2e8f0); background: transparent; color: var(--text-muted, #94a3b8); opacity: 0.45; cursor: not-allowed;">
                    <svg style="width: 14px; height: 14px; max-width: 14px; max-height: 14px; stroke: currentColor; fill: none; stroke-width: 2.2; display: inline-block;" viewBox="0 0 24 24">
                        <polyline points="9 18 15 12 9 6"></polyline>
                    </svg>
                </span>
            @endif

        </div>

    </nav>
@endif
