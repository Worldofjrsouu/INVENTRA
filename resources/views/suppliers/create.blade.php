@extends('layouts.app')

@section('content')
<div class="container" style="max-width: 760px; margin: 30px auto; padding: 0 24px 40px;">

    <div style="margin-bottom: 20px;">
        <a href="{{ route('suppliers.index') }}" style="color: #2563eb; text-decoration: none; font-weight: 600; font-size: 14px; display: inline-flex; align-items: center; gap: 6px;">
            <i data-lucide="arrow-left" style="width: 16px; height: 16px;"></i> Back to Suppliers
        </a>
    </div>

    <div class="card" style="background: var(--card-bg); border-radius: 14px; padding: 30px; box-shadow: 0 2px 10px rgba(0, 0, 0, 0.04); border: 1px solid var(--border);">

        <h1 style="font-size: 30px; font-weight: 800; color: var(--text-dark); margin: 0 0 6px 0;">Add New Supplier</h1>
        <p style="color: var(--text-muted); font-size: 14px; margin: 0 0 24px 0;">Register supplement distributor contact information.</p>

        @if($errors->any())
            <div style="background: #fef2f2; color: #991b1b; border: 1px solid #fecaca; padding: 14px 18px; border-radius: 10px; margin-bottom: 22px; font-size: 14px;">
                <strong>Please check the following errors:</strong>
                <ul style="margin: 6px 0 0 20px;">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form action="{{ route('suppliers.store') }}" method="POST">
            @csrf

            <div style="margin-bottom: 18px;">
                <label for="supplier_name" style="display: block; font-size: 15px; font-weight: 700; color: var(--text-dark); margin-bottom: 6px;">Supplier Business Name *</label>
                <input type="text" id="supplier_name" name="supplier_name" value="{{ old('supplier_name') }}" placeholder="e.g. Apex Nutrition Dist." required style="width: 100%; padding: 11px 14px; border: 1px solid var(--border); border-radius: 8px; font-size: 16px; box-sizing: border-box; background: var(--input-bg); color: var(--text-dark);">
            </div>

            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 16px; margin-bottom: 18px;">
                <div>
                    <label for="contact_person" style="display: block; font-size: 15px; font-weight: 700; color: var(--text-dark); margin-bottom: 6px;">Contact Person</label>
                    <input type="text" id="contact_person" name="contact_person" value="{{ old('contact_person') }}" placeholder="e.g. John Doe" style="width: 100%; padding: 11px 14px; border: 1px solid var(--border); border-radius: 8px; font-size: 16px; box-sizing: border-box; background: var(--input-bg); color: var(--text-dark);">
                </div>

                <div>
                    <label for="phone_number" style="display: block; font-size: 15px; font-weight: 700; color: var(--text-dark); margin-bottom: 6px;">Phone Number</label>
                    <input type="text" id="phone_number" name="phone_number" value="{{ old('phone_number') }}" placeholder="0912-345-6789" style="width: 100%; padding: 11px 14px; border: 1px solid var(--border); border-radius: 8px; font-size: 16px; box-sizing: border-box; background: var(--input-bg); color: var(--text-dark);">
                </div>
            </div>

            <div style="margin-bottom: 18px;">
                <label for="email" style="display: block; font-size: 15px; font-weight: 700; color: var(--text-dark); margin-bottom: 6px;">Email Address</label>
                <input type="email" id="email" name="email" value="{{ old('email') }}" placeholder="supplier@example.com" style="width: 100%; padding: 11px 14px; border: 1px solid var(--border); border-radius: 8px; font-size: 16px; box-sizing: border-box; background: var(--input-bg); color: var(--text-dark);">
            </div>

            <div style="margin-bottom: 24px;">
                <label for="address" style="display: block; font-size: 15px; font-weight: 700; color: var(--text-dark); margin-bottom: 6px;">Office / Warehouse Address</label>
                <textarea id="address" name="address" rows="3" placeholder="Full address" style="width: 100%; padding: 11px 14px; border: 1px solid var(--border); border-radius: 8px; font-size: 16px; box-sizing: border-box; background: var(--input-bg); color: var(--text-dark); font-family: inherit;">{{ old('address') }}</textarea>
            </div>

            <div style="display: flex; gap: 12px; align-items: center;">
                <button type="submit" style="display: inline-flex; align-items: center; gap: 8px; background: #2563eb; color: white; border: none; padding: 12px 24px; border-radius: 8px; cursor: pointer; font-weight: 700; font-size: 16px;">
                    <i data-lucide="plus-circle" style="width: 16px; height: 16px;"></i> Save Supplier
                </button>

                <a href="{{ route('suppliers.index') }}" style="display: inline-flex; align-items: center; gap: 6px; background: transparent; color: var(--text-muted); border: 1px solid var(--border); padding: 12px 20px; border-radius: 8px; text-decoration: none; font-size: 14px; font-weight: 600;">
                    Cancel
                </a>
            </div>
        </form>

    </div>

</div>
@endsection
