@extends('layouts.app')

@section('title', 'Review Supplier Recommendation #' . $supplierRecommendation->id)

@section('content')
<div class="container" style="max-width: 860px; margin: 28px auto; padding: 0 20px 36px;">

    <div style="margin-bottom: 18px;">
        <a href="{{ route('admin.supplier-recommendations.index') }}" style="color: #2563eb; text-decoration: none; font-weight: 600; font-size: 14px; display: inline-flex; align-items: center; gap: 6px;">
            <i data-lucide="arrow-left" style="width: 16px; height: 16px;"></i> Back to Supplier Recommendations
        </a>
    </div>

    @if(session('success'))
        <div style="background: #ecfdf5; border: 1px solid #a7f3d0; color: #047857; border-radius: 10px; padding: 13px 18px; margin-bottom: 18px; font-size: 14px; font-weight: 600;">
            ✓ {{ session('success') }}
        </div>
    @endif

    @if($errors->any())
        <div style="background: #fef2f2; border: 1px solid #fecaca; color: #991b1b; border-radius: 10px; padding: 13px 18px; margin-bottom: 18px; font-size: 14px;">
            <ul style="margin: 0 0 0 18px;">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="card" style="background: var(--card-bg); border: 1px solid var(--border); border-radius: 14px; padding: 26px; margin-bottom: 20px;">
        <div style="display: flex; justify-content: space-between; align-items: flex-start; flex-wrap: wrap; gap: 12px; margin-bottom: 18px;">
            <div>
                <h1 style="margin: 0 0 4px; color: var(--text-dark);">{{ $supplierRecommendation->supplier_name }}</h1>
                <p style="margin: 0; font-size: 13px; color: var(--text-muted);">
                    Recommended by <strong>{{ $supplierRecommendation->recommender?->name ?? 'Procurement Officer' }}</strong>
                    on {{ $supplierRecommendation->created_at?->format('M d, Y h:i A') }}
                </p>
            </div>
            @php
                $sColors = match($supplierRecommendation->status) {
                    'approved' => 'background:#dcfce7;color:#15803d;',
                    'rejected' => 'background:#fee2e2;color:#dc2626;',
                    default    => 'background:#fef3c7;color:#b45309;',
                };
            @endphp
            <span style="padding: 6px 14px; border-radius: 999px; font-size: 13px; font-weight: 700; {{ $sColors }}">
                {{ $supplierRecommendation->statusLabel() }}
            </span>
        </div>

        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 16px; margin-bottom: 18px;">
            <div>
                <div style="font-size: 12px; font-weight: 700; color: var(--text-muted); text-transform: uppercase;">Contact Person</div>
                <div style="font-size: 15px; font-weight: 600; color: var(--text-dark); margin-top: 3px;">{{ $supplierRecommendation->contact_person ?: 'Not specified' }}</div>
            </div>
            <div>
                <div style="font-size: 12px; font-weight: 700; color: var(--text-muted); text-transform: uppercase;">Phone Number</div>
                <div style="font-size: 15px; font-weight: 600; color: var(--text-dark); margin-top: 3px;">{{ $supplierRecommendation->phone_number ?: 'Not specified' }}</div>
            </div>
            <div>
                <div style="font-size: 12px; font-weight: 700; color: var(--text-muted); text-transform: uppercase;">Email Address</div>
                <div style="font-size: 15px; font-weight: 600; color: var(--text-dark); margin-top: 3px;">{{ $supplierRecommendation->email ?: 'Not specified' }}</div>
            </div>
            <div>
                <div style="font-size: 12px; font-weight: 700; color: var(--text-muted); text-transform: uppercase;">Business Address</div>
                <div style="font-size: 15px; font-weight: 600; color: var(--text-dark); margin-top: 3px;">{{ $supplierRecommendation->address ?: 'Not specified' }}</div>
            </div>
        </div>

        <div style="margin-bottom: 18px;">
            <div style="font-size: 12px; font-weight: 700; color: var(--text-muted); text-transform: uppercase; margin-bottom: 4px;">Reason for Recommendation</div>
            <div style="padding: 12px 14px; border-radius: 8px; background: var(--background); border: 1px solid var(--border); color: var(--text-dark); font-size: 14px;">
                {{ $supplierRecommendation->reason }}
            </div>
        </div>

        @if($supplierRecommendation->isPending() && $existingDuplicate)
            <div style="background: #fef2f2; border: 1px solid #fecaca; color: #991b1b; border-radius: 10px; padding: 14px 16px; margin-bottom: 18px; font-size: 13.5px; font-weight: 600;">
                Duplicate Warning: An official supplier named "{{ $existingDuplicate->supplier_name }}" already exists ({{ $existingDuplicate->trashed() ? 'Archived' : 'Active' }}). Approval is blocked to prevent duplicate supplier records.
            </div>
        @endif

        @if($supplierRecommendation->isPending())
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 16px; margin-top: 18px;">
                <form method="POST" action="{{ route('admin.supplier-recommendations.approve', $supplierRecommendation) }}" style="padding: 18px; border-radius: 10px; border: 1px solid #a7f3d0; background: var(--background);">
                    @csrf
                    <h3 style="margin: 0 0 8px; color: #15803d;">Approve &amp; Create Official Supplier</h3>
                    <label for="approve_notes" style="display: block; font-size: 12.5px; font-weight: 700; color: var(--text-muted); margin-bottom: 5px;">Admin Notes (Optional)</label>
                    <textarea id="approve_notes" name="review_notes" rows="2" maxlength="1000" placeholder="Optional onboarding remarks..."
                        style="width: 100%; padding: 9px 12px; border: 1px solid var(--border); border-radius: 8px; background: var(--input-bg); color: var(--text-dark); font-family: inherit; margin-bottom: 12px;"></textarea>
                    <button type="submit" style="background: #16a34a; color: #ffffff; border: none; padding: 10px 18px; border-radius: 8px; font-weight: 700; cursor: pointer;">
                        Approve &amp; Create Supplier
                    </button>
                </form>

                <form method="POST" action="{{ route('admin.supplier-recommendations.reject', $supplierRecommendation) }}" style="padding: 18px; border-radius: 10px; border: 1px solid #fecaca; background: var(--background);">
                    @csrf
                    <h3 style="margin: 0 0 8px; color: #dc2626;">Reject Recommendation</h3>
                    <label for="reject_notes" style="display: block; font-size: 12.5px; font-weight: 700; color: var(--text-muted); margin-bottom: 5px;">Rejection Reason *</label>
                    <textarea id="reject_notes" name="review_notes" rows="2" required maxlength="1000" placeholder="Explain why this supplier recommendation is rejected..."
                        style="width: 100%; padding: 9px 12px; border: 1px solid var(--border); border-radius: 8px; background: var(--input-bg); color: var(--text-dark); font-family: inherit; margin-bottom: 12px;"></textarea>
                    <button type="submit" style="background: #dc2626; color: #ffffff; border: none; padding: 10px 18px; border-radius: 8px; font-weight: 700; cursor: pointer;">
                        Reject Recommendation
                    </button>
                </form>
            </div>
        @else
            <div style="padding: 16px; border-radius: 10px; border: 1px solid var(--border); background: var(--background);">
                <div style="font-size: 13px; font-weight: 700; color: var(--text-dark); margin-bottom: 6px;">Admin Review Decision</div>
                <div style="font-size: 13px; color: var(--text-muted); margin-bottom: 8px;">
                    Reviewed by <strong>{{ $supplierRecommendation->reviewer?->name ?? 'Administrator' }}</strong>
                    on {{ $supplierRecommendation->reviewed_at?->format('M d, Y h:i A') ?? '—' }}
                </div>
                <div style="font-size: 14px; color: var(--text-dark); margin-bottom: 8px;">
                    <strong>Review Notes:</strong> {{ $supplierRecommendation->review_notes ?: 'No additional notes provided.' }}
                </div>
                @if($supplierRecommendation->approvedSupplier)
                    <a href="{{ route('suppliers.show', $supplierRecommendation->approvedSupplier->id) }}" style="color: #2563eb; font-weight: 700; text-decoration: none; font-size: 13.5px;">
                        Open Official Supplier Profile →
                    </a>
                @endif
            </div>
        @endif
    </div>

</div>
@endsection
