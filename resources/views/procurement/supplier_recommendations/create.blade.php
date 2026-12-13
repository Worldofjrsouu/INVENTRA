@extends('layouts.app')

@section('title', 'Recommend New Supplier')

@section('content')
<div class="container" style="max-width: 780px; margin: 28px auto; padding: 0 20px 36px;">

    <div style="margin-bottom: 18px; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 10px;">
        <a href="{{ route('procurement.suppliers.index') }}" style="color: #2563eb; text-decoration: none; font-weight: 600; font-size: 14px; display: inline-flex; align-items: center; gap: 6px;">
            <i data-lucide="arrow-left" style="width: 16px; height: 16px;"></i> Back to Suppliers
        </a>
        <a href="{{ route('procurement.supplier-recommendations.index') }}" style="color: var(--text-muted); text-decoration: none; font-weight: 600; font-size: 13.5px;">
            View My Recommendations →
        </a>
    </div>

    <div class="card" style="background: var(--card-bg); padding: 28px; border: 1px solid var(--border); border-radius: 14px;">
        <h1 style="margin: 0 0 6px; color: var(--text-dark);">Recommend New Supplier</h1>
        <p style="margin: 0 0 22px; font-size: 14px; color: var(--text-muted);">
            Submit a proposed supplier for Administrator review. Recommendations do not create an official supplier record until approved by an Administrator.
        </p>

        @if($errors->any())
            <div style="background: #fef2f2; color: #991b1b; border: 1px solid #fecaca; padding: 14px 18px; border-radius: 10px; margin-bottom: 20px; font-size: 14px;">
                <strong>Please check the following errors:</strong>
                <ul style="margin: 6px 0 0 20px;">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form action="{{ route('procurement.supplier-recommendations.store') }}" method="POST">
            @csrf

            <div style="margin-bottom: 16px;">
                <label for="supplier_name" style="display: block; font-weight: 700; color: var(--text-dark); margin-bottom: 6px;">Proposed Supplier Name *</label>
                <input type="text" id="supplier_name" name="supplier_name" value="{{ old('supplier_name') }}" required maxlength="255" placeholder="e.g. Prime Fit Nutrition Distributors"
                    style="width: 100%; padding: 11px 14px; border: 1px solid var(--border); border-radius: 8px; background: var(--input-bg); color: var(--text-dark);">
            </div>

            <div style="margin-bottom: 16px;">
                <label for="contact_person" style="display: block; font-weight: 700; color: var(--text-dark); margin-bottom: 6px;">Contact Person</label>
                <input type="text" id="contact_person" name="contact_person" value="{{ old('contact_person') }}" maxlength="255" placeholder="Primary distributor representative"
                    style="width: 100%; padding: 11px 14px; border: 1px solid var(--border); border-radius: 8px; background: var(--input-bg); color: var(--text-dark);">
            </div>

            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 16px; margin-bottom: 16px;">
                <div>
                    <label for="phone_number" style="display: block; font-weight: 700; color: var(--text-dark); margin-bottom: 6px;">Phone Number</label>
                    <input type="text" id="phone_number" name="phone_number" value="{{ old('phone_number') }}" maxlength="20" placeholder="e.g. 09171234567"
                        style="width: 100%; padding: 11px 14px; border: 1px solid var(--border); border-radius: 8px; background: var(--input-bg); color: var(--text-dark);">
                </div>

                <div>
                    <label for="email" style="display: block; font-weight: 700; color: var(--text-dark); margin-bottom: 6px;">Email Address</label>
                    <input type="email" id="email" name="email" value="{{ old('email') }}" maxlength="255" placeholder="contact@supplier.com"
                        style="width: 100%; padding: 11px 14px; border: 1px solid var(--border); border-radius: 8px; background: var(--input-bg); color: var(--text-dark);">
                </div>
            </div>

            <div style="margin-bottom: 16px;">
                <label for="address" style="display: block; font-weight: 700; color: var(--text-dark); margin-bottom: 6px;">Business Address</label>
                <input type="text" id="address" name="address" value="{{ old('address') }}" maxlength="255" placeholder="Warehouse or office address"
                    style="width: 100%; padding: 11px 14px; border: 1px solid var(--border); border-radius: 8px; background: var(--input-bg); color: var(--text-dark);">
            </div>

            <div style="margin-bottom: 22px;">
                <label for="reason" style="display: block; font-weight: 700; color: var(--text-dark); margin-bottom: 6px;">Reason for Recommendation *</label>
                <textarea id="reason" name="reason" rows="4" required maxlength="1500" placeholder="Explain why this supplier should be added (product availability, lead times, backup sourcing, etc.)..."
                    style="width: 100%; padding: 11px 14px; border: 1px solid var(--border); border-radius: 8px; background: var(--input-bg); color: var(--text-dark); font-family: inherit;">{{ old('reason') }}</textarea>
            </div>

            <div style="display: flex; gap: 10px; align-items: center;">
                <button type="submit" style="background: #2563eb; color: #ffffff; border: none; padding: 11px 22px; border-radius: 8px; font-weight: 700; cursor: pointer;">Submit for Admin Review</button>
                <a href="{{ route('procurement.suppliers.index') }}" style="padding: 11px 18px; border: 1px solid var(--border); border-radius: 8px; color: var(--text-muted); text-decoration: none; font-weight: 600;">Cancel</a>
            </div>
        </form>
    </div>

</div>
@endsection
