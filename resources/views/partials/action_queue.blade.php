@if(!empty($queue))
<div class="card action-queue" id="actionQueue" style="background: var(--card-bg); border: 1px solid var(--border); border-radius: 14px; padding: 20px; margin-bottom: 22px;">
    <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 8px; margin-bottom: 14px;">
        <h2 style="margin: 0; font-size: 18px; color: var(--text-dark);">{{ $queue['title'] }}</h2>
        <span style="font-size: 12px; color: var(--text-muted);">Live counts &middot; click a card to open the filtered page</span>
    </div>

    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(190px, 1fr)); gap: 12px;">
        @foreach($queue['items'] as $item)
            @php
                $active = $item['count'] > 0;
                $urgent = $active && $item['level'] === 'urgent';
                $accent = $urgent ? '#dc2626' : ($active ? '#2563eb' : 'var(--text-muted)');
            @endphp
            <a href="{{ $item['url'] }}" class="action-queue-item" data-queue="{{ \Illuminate\Support\Str::slug($item['label']) }}"
               style="display: block; text-decoration: none; padding: 14px; border-radius: 12px; border: 1px solid {{ $urgent ? '#fecaca' : 'var(--border)' }}; background: var(--background); color: var(--text-dark);">
                <div style="display: flex; justify-content: space-between; align-items: center;">
                    <span style="font-size: 12px; font-weight: 700; text-transform: uppercase; color: var(--text-muted);">{{ $item['label'] }}</span>
                    <i data-lucide="{{ $item['icon'] }}" style="width: 16px; height: 16px; color: {{ $accent }};"></i>
                </div>
                <div class="action-queue-count" style="font-size: 28px; font-weight: 800; margin-top: 6px; color: {{ $accent }};">{{ $item['count'] }}</div>
                <div style="font-size: 12px; color: var(--text-muted); margin-top: 2px;">{{ $active ? $item['hint'] : 'Nothing pending' }}</div>
            </a>
        @endforeach
    </div>

    <div style="margin-top: 16px; padding-top: 14px; border-top: 1px solid var(--border);">
        <div style="font-size: 13px; font-weight: 700; color: var(--text-dark); margin-bottom: 8px;">{{ $queue['recent_title'] }}</div>
        @forelse($queue['recent'] as $row)
            <div style="display: flex; justify-content: space-between; gap: 10px; flex-wrap: wrap; padding: 6px 0; font-size: 13px;">
                <span style="color: var(--text-dark); font-weight: 600;">{{ $row['label'] }}</span>
                <span style="color: var(--text-muted);">{{ $row['sub'] }}</span>
            </div>
        @empty
            <div style="font-size: 13px; color: var(--text-muted);">No recent activity recorded yet.</div>
        @endforelse
    </div>
</div>
@endif
