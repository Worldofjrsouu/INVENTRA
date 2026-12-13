@extends('layouts.app')

@section('title', 'Edit Supplier')

@section('content')
<div class="container" style="max-width: 760px; margin: 28px auto; padding: 0 20px 36px;">

    <div style="margin-bottom: 18px;">
        <a href="{{ route('procurement.suppliers.index') }}" style="color: #2563eb; text-decoration: none; font-weight: 600; font-size: 14px; display: inline-flex; align-items: center; gap: 6px;">
            <i data-lucide="arrow-left" style="width: 16px; height: 16px;"></i> Back to Suppliers
        </a>
    </div>

    <div class="card" style="background: var(--card-bg); padding: 28px;">
        <h1 style="margin: 0 0 6px; color: var(--text-dark);">Edit Supplier</h1>
        <p style="margin: 0 0 22px; font-size: 14px; color: var(--text-muted);">Update supplier contact records for {{ $supplier->supplier_name }}.</p>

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

        <form action="{{ route('procurement.suppliers.update', $supplier) }}" method="POST">
            @csrf
            @method('PUT')

            <div style="margin-bottom: 16px;">
                <label style="display: block; font-weight: 700; color: var(--text-dark); margin-bottom: 6px;">Supplier Name (Official Identity — Admin Only)</label>
                <input type="text" value="{{ $supplier->supplier_name }}" disabled readonly
                    style="width: 100%; padding: 11px 14px; border: 1px solid var(--border); border-radius: 8px; background: var(--background); color: var(--text-muted); cursor: not-allowed;">
                <small style="display: block; margin-top: 5px; font-size: 12px; color: var(--text-muted);">Only an Administrator can modify supplier identity or archive/restore supplier records.</small>
            </div>

            <div style="margin-bottom: 16px;">
                <label for="contact_person" style="display: block; font-weight: 700; color: var(--text-dark); margin-bottom: 6px;">Contact Person</label>
                <input type="text" id="contact_person" name="contact_person" value="{{ old('contact_person', $supplier->contact_person) }}"
                    style="width: 100%; padding: 11px 14px; border: 1px solid var(--border); border-radius: 8px; background: var(--input-bg); color: var(--text-dark);">
            </div>

            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 16px; margin-bottom: 16px;">
                <div>
                    <label for="phone_number" style="display: block; font-weight: 700; color: var(--text-dark); margin-bottom: 6px;">Phone Number</label>
                    <input type="text" id="phone_number" name="phone_number" value="{{ old('phone_number', $supplier->phone_number) }}"
                        style="width: 100%; padding: 11px 14px; border: 1px solid var(--border); border-radius: 8px; background: var(--input-bg); color: var(--text-dark);">
                </div>

                <div>
                    <label for="email" style="display: block; font-weight: 700; color: var(--text-dark); margin-bottom: 6px;">Email Address</label>
                    <input type="email" id="email" name="email" value="{{ old('email', $supplier->email) }}"
                        style="width: 100%; padding: 11px 14px; border: 1px solid var(--border); border-radius: 8px; background: var(--input-bg); color: var(--text-dark);">
                </div>
            </div>

            <div style="margin-bottom: 22px;">
                <label for="address" style="display: block; font-weight: 700; color: var(--text-dark); margin-bottom: 6px;">Address</label>
                <input type="text" id="address" name="address" value="{{ old('address', $supplier->address) }}"
                    style="width: 100%; padding: 11px 14px; border: 1px solid var(--border); border-radius: 8px; background: var(--input-bg); color: var(--text-dark);">
            </div>

            <div style="display: flex; gap: 10px; align-items: center;">
                <button type="submit" style="background: #2563eb; color: #ffffff; border: none; padding: 11px 22px; border-radius: 8px; font-weight: 700; cursor: pointer;">Update Supplier</button>
                <a href="{{ route('procurement.suppliers.index') }}" style="padding: 11px 18px; border: 1px solid var(--border); border-radius: 8px; color: var(--text-muted); text-decoration: none; font-weight: 600;">Cancel</a>
            </div>
        </form>
    </div>

</div>
@endsection
