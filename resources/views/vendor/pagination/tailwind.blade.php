@if ($paginator->hasPages())
    <nav role="navigation" aria-label="{{ __('Pagination Navigation') }}" class="flex flex-col sm:flex-row items-center justify-between gap-4 py-3">
        <!-- Results Summary Info -->
        <div class="text-xs text-slate-500 font-medium">
            {{ __('Showing') }}
            <span class="font-bold text-slate-800">{{ $paginator->firstItem() ?? 0 }}</span>
            {{ __('to') }}
            <span class="font-bold text-slate-800">{{ $paginator->lastItem() ?? 0 }}</span>
            {{ __('of') }}
            <span class="font-bold text-slate-800">{{ $paginator->total() }}</span>
            {{ __('records') }}
        </div>

        <!-- Pill-Based Segmented Navigation Capsules -->
        <div class="inline-flex items-center gap-1.5 p-1 rounded-2xl bg-slate-100/80 border border-slate-200/90 shadow-2xs font-mono text-xs">
            {{-- Previous Page Link --}}
            @if ($paginator->onFirstPage())
                <span class="inline-flex items-center gap-1 px-3 py-1.5 rounded-xl text-slate-400 bg-white/40 cursor-not-allowed select-none border border-transparent font-sans">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
                    <span class="hidden sm:inline font-semibold">{{ __('Prev') }}</span>
                </span>
            @else
                <a href="{{ $paginator->previousPageUrl() }}" rel="prev" 
                   class="inline-flex items-center gap-1 px-3 py-1.5 rounded-xl text-slate-700 bg-white hover:bg-sky-50 hover:text-brand-sky transition-all shadow-2xs border border-slate-200 font-sans font-semibold">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
                    <span class="hidden sm:inline">{{ __('Prev') }}</span>
                </a>
            @endif

            {{-- Pagination Elements --}}
            @foreach ($elements as $element)
                {{-- "Three Dots" Separator --}}
                @if (is_string($element))
                    <span class="px-2 py-1 text-slate-400 select-none font-bold">{{ $element }}</span>
                @endif

                {{-- Array Of Links --}}
                @if (is_array($element))
                    @foreach ($element as $page => $url)
                        @if ($page == $paginator->currentPage())
                            <span aria-current="page" 
                                  class="inline-flex items-center justify-center min-w-[32px] h-8 px-2.5 rounded-xl font-bold bg-brand-sky text-white shadow-xs border border-sky-600 select-none">
                                {{ $page }}
                            </span>
                        @else
                            <a href="{{ $url }}" 
                               class="inline-flex items-center justify-center min-w-[32px] h-8 px-2.5 rounded-xl font-medium text-slate-700 bg-white hover:bg-sky-50 hover:text-brand-sky border border-slate-200 hover:border-sky-300 transition-all shadow-2xs">
                                {{ $page }}
                            </a>
                        @endif
                    @endforeach
                @endif
            @endforeach

            {{-- Next Page Link --}}
            @if ($paginator->hasMorePages())
                <a href="{{ $paginator->nextPageUrl() }}" rel="next" 
                   class="inline-flex items-center gap-1 px-3 py-1.5 rounded-xl text-slate-700 bg-white hover:bg-sky-50 hover:text-brand-sky transition-all shadow-2xs border border-slate-200 font-sans font-semibold">
                    <span class="hidden sm:inline">{{ __('Next') }}</span>
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                </a>
            @else
                <span class="inline-flex items-center gap-1 px-3 py-1.5 rounded-xl text-slate-400 bg-white/40 cursor-not-allowed select-none border border-transparent font-sans">
                    <span class="hidden sm:inline font-semibold">{{ __('Next') }}</span>
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                </span>
            @endif
        </div>
    </nav>
@endif
