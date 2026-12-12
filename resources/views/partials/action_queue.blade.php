@if(!empty($queue))
@php
    $queueTotalCount = collect($queue['items'] ?? [])->sum('count');
    $queueActiveCount = collect($queue['items'] ?? [])->filter(fn ($i) => ($i['count'] ?? 0) > 0)->count();
    $queueTotalItems = count($queue['items'] ?? []);
@endphp
<div class="bento-dark-queue action-queue" id="actionQueue">
    <div class="bento-dark-queue-head">
        <div>
            <h2 class="bento-dark-queue-title">{{ $queue['title'] }}</h2>
            <div class="bento-dark-queue-sub">{{ $queueTotalCount }} pending item(s) across queues</div>
        </div>
        <div class="bento-dark-queue-total">{{ $queueActiveCount }}/{{ $queueTotalItems }} active</div>
    </div>

    <div class="bento-queue-list">
        @foreach($queue['items'] as $item)
            @php
                $active = $item['count'] > 0;
                $urgent = $active && $item['level'] === 'urgent';
                $itemClass = $urgent ? 'bento-queue-item-urgent' : ($active ? 'bento-queue-item-active' : '');
            @endphp
            <a href="{{ $item['url'] }}" class="action-queue-item {{ $itemClass }}" data-queue="{{ \Illuminate\Support\Str::slug($item['label']) }}">
                <div style="display: flex; align-items: center; gap: 11px; min-width: 0; flex: 1;">
                    <span class="bento-queue-icon">
                        <i data-lucide="{{ $item['icon'] }}" style="width: 16px; height: 16px;"></i>
                    </span>
                    <div class="bento-queue-copy">
                        <div class="bento-queue-name">{{ $item['label'] }}</div>
                        <div class="bento-queue-hint">{{ $active ? $item['hint'] : 'Nothing pending' }}</div>
                    </div>
                </div>
                <span class="action-queue-count bento-queue-badge">{{ $item['count'] }}</span>
            </a>
        @endforeach
    </div>

    <div class="bento-queue-recent">
        <div class="bento-queue-recent-title">{{ $queue['recent_title'] }}</div>
        @forelse($queue['recent'] as $row)
            <div class="bento-queue-recent-row">
                <span style="color: var(--inv-text); font-weight: 600;">{{ $row['label'] }}</span>
                <span style="color: var(--inv-text-muted); font-size: 12px;">{{ $row['sub'] }}</span>
            </div>
        @empty
            <div style="font-size: 13px; color: var(--inv-text-muted);">No recent activity recorded yet.</div>
        @endforelse
    </div>
</div>
@endif
