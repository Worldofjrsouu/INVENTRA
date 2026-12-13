@extends('layouts.app')

@section('title', 'My Supplier Recommendations')

@section('content')
<div class="container" style="width: 100%; max-width: 100%; margin: 0; padding: 28px; box-sizing: border-box;">

    <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 14px; margin-bottom: 22px;">
        <div>
            <h1 style="margin: 0 0 4px; color: var(--text-dark);">My Supplier Recommendations</h1>
            <p style="margin: 0; font-size: 14px; color: var(--text-muted);">Track proposed suppliers submitted for Administrator approval.</p>
        </div>
        <div style="display: flex; gap: 10px; flex-wrap: wrap;">
            <a href="{{ route('procurement.supplier-recommendations.create') }}" style="display: inline-flex; align-items: center; gap: 7px; background: #2563eb; color: #ffffff; padding: 10px 18px; border-radius: 9px; text-decoration: none; font-weight: 700; font-size: 13.5px;">
                <i data-lucide="send" style="width: 16px; height: 16px;"></i> Recommend Supplier
            </a>
            <a href="{{ route('procurement.suppliers.index') }}" style="display: inline-flex; align-items: center; gap: 7px; background: var(--card-bg); color: var(--text-dark); border: 1px solid var(--border); padding: 10px 16px; border-radius: 9px; text-decoration: none; font-weight: 600; font-size: 13.5px;">
                <i data-lucide="arrow-left" style="width: 16px; height: 16px;"></i> Back to Suppliers
            </a>
        </div>
    </div>

    @if(session('success'))
        <div style="background: #ecfdf5; color: #047857; border: 1px solid #a7f3d0; padding: 13px 16px; border-radius: 10px; margin-bottom: 18px; font-size: 14px; font-weight: 600;">
            ✓ {{ session('success') }}
        </div>
    @endif

    @if(!$tableReady)
        <div class="card" style="background: #fffbeb; border: 1px solid #fde68a; color: #92400e; padding: 18px; border-radius: 12px;">
            Supplier Recommendations table is not yet migrated in this database environment. Please contact your Administrator.
        </div>
    @else
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 14px; margin-bottom: 20px;">
            <div class="card" style="background: var(--card-bg); padding: 18px; border: 1px solid var(--border); border-radius: 12px;">
                <div style="font-size: 12px; font-weight: 700; text-transform: uppercase; color: var(--text-muted);">Pending Admin Review</div>
                <div style="font-size: 28px; font-weight: 800; color: #b45309; margin-top: 4px;">{{ $stats['pending'] }}</div>
            </div>
            <div class="card" style="background: var(--card-bg); padding: 18px; border: 1px solid var(--border); border-radius: 12px;">
                <div style="font-size: 12px; font-weight: 700; text-transform: uppercase; color: var(--text-muted);">Approved</div>
                <div style="font-size: 28px; font-weight: 800; color: #16a34a; margin-top: 4px;">{{ $stats['approved'] }}</div>
            </div>
            <div class="card" style="background: var(--card-bg); padding: 18px; border: 1px solid var(--border); border-radius: 12px;">
                <div style="font-size: 12px; font-weight: 700; text-transform: uppercase; color: var(--text-muted);">Rejected</div>
                <div style="font-size: 28px; font-weight: 800; color: #dc2626; margin-top: 4px;">{{ $stats['rejected'] }}</div>
            </div>
        </div>

        <div class="card" style="background: var(--card-bg); border: 1px solid var(--border); border-radius: 12px; overflow: hidden;">
            <div style="width: 100%; overflow-x: auto;">
                <table style="width: 100%; border-collapse: collapse; min-width: 780px;">
                    <thead>
                        <tr style="border-bottom: 1px solid var(--border); text-align: left;">
                            <th style="padding: 13px 16px;">Proposed Supplier</th>
                            <th style="padding: 13px 16px;">Contact Details</th>
                            <th style="padding: 13px 16px;">Reason</th>
                            <th style="padding: 13px 16px;">Status</th>
                            <th style="padding: 13px 16px;">Admin Notes</th>
                            <th style="padding: 13px 16px;">Submitted</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($recommendations as $rec)
                            <tr style="border-bottom: 1px solid var(--border);">
                                <td style="padding: 13px 16px; font-weight: 700; color: var(--text-dark);">
                                    {{ $rec->supplier_name }}
                                    @if($rec->address)
                                        <div style="font-size: 12px; font-weight: 400; color: var(--text-muted);">{{ $rec->address }}</div>
                                    @endif
                                </td>
                                <td style="padding: 13px 16px; font-size: 13px;">
                                    <div>{{ $rec->contact_person ?: '—' }}</div>
                                    <div style="color: var(--text-muted);">{{ $rec->phone_number ?: '' }} {{ $rec->email ? '· ' . $rec->email : '' }}</div>
                                </td>
                                <td style="padding: 13px 16px; font-size: 13px; color: var(--text-dark); max-width: 260px;">{{ $rec->reason }}</td>
                                <td style="padding: 13px 16px;">
                                    @php
                                        $sColors = match($rec->status) {
                                            'approved' => 'background:#dcfce7;color:#15803d;',
                                            'rejected' => 'background:#fee2e2;color:#dc2626;',
                                            default    => 'background:#fef3c7;color:#b45309;',
                                        };
                                    @endphp
                                    <span style="display:inline-block; padding:4px 10px; border-radius:999px; font-size:12px; font-weight:700; {{ $sColors }}">{{ $rec->statusLabel() }}</span>
                                </td>
                                <td style="padding: 13px 16px; font-size: 13px; color: var(--text-muted);">
                                    {{ $rec->review_notes ?: '—' }}
                                </td>
                                <td style="padding: 13px 16px; font-size: 13px; color: var(--text-muted); white-space: nowrap;">
                                    {{ $rec->created_at?->format('M d, Y h:i A') }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" style="padding: 32px; text-align: center; color: var(--text-muted);">
                                    No supplier recommendations submitted yet.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if($recommendations instanceof \Illuminate\Pagination\LengthAwarePaginator && $recommendations->hasPages())
                <div style="padding: 14px 18px; border-top: 1px solid var(--border);">
                    {{ $recommendations->links('vendor.pagination.custom') }}
                </div>
            @endif
        </div>
    @endif
</div>
@endsection
