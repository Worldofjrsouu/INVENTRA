@extends('layouts.app')

@section('content')
<div class="container" style="max-width: 800px; margin: 30px auto; padding: 20px;">

    <div style="margin-bottom: 20px;">
        <a href="{{ route('staff.suppliers.index') }}" style="color: #2563eb; text-decoration: none; font-weight: 600; font-size: 16px; display: inline-flex; align-items: center; gap: 6px;">
            <i data-lucide="arrow-left" style="width: 16px; height: 16px;"></i> Back to Suppliers
        </a>
    </div>

    <div class="card" style="background: var(--card-bg); border-radius: 14px; padding: 28px; box-shadow: 0 2px 10px rgba(0, 0, 0, 0.04); border: 1px solid var(--border);">

        <div style="margin-bottom: 24px; padding-bottom: 18px; border-bottom: 1px solid var(--border);">
            <h1 style="font-size: 30px; font-weight: 700; color: var(--text-dark); margin: 0 0 6px 0;">{{ $supplier->supplier_name }}</h1>
            <span style="font-size: 13px; color: var(--text-muted);">
                Supplier ID: #{{ $supplier->id }}
            </span>
        </div>

        <div style="width: 100%; overflow-x: auto; -webkit-overflow-scrolling: touch;">
            <table style="width: 100%; border-collapse: collapse; font-size: 16px;">
            <tr style="border-bottom: 1px solid var(--border);">
                <td style="padding: 14px 0; color: var(--text-muted); font-weight: 600; width: 40%;">Supplier Name</td>
                <td style="padding: 14px 0; color: var(--text-dark); font-weight: 600; text-align: right;">{{ $supplier->supplier_name }}</td>
            </tr>
            <tr style="border-bottom: 1px solid var(--border);">
                <td style="padding: 14px 0; color: var(--text-muted); font-weight: 600;">Contact Person</td>
                <td style="padding: 14px 0; color: var(--text-dark); font-weight: 600; text-align: right;">{{ $supplier->contact_person ?? 'N/A' }}</td>
            </tr>
            <tr style="border-bottom: 1px solid var(--border);">
                <td style="padding: 14px 0; color: var(--text-muted); font-weight: 600;">Phone Number</td>
                <td style="padding: 14px 0; color: var(--text-dark); font-weight: 600; text-align: right;">{{ $supplier->phone_number ?? 'N/A' }}</td>
            </tr>
            <tr style="border-bottom: 1px solid var(--border);">
                <td style="padding: 14px 0; color: var(--text-muted); font-weight: 600;">Email Address</td>
                <td style="padding: 14px 0; text-align: right;">
                    @if ($supplier->email)
                        <a href="mailto:{{ $supplier->email }}" style="color: #2563eb; text-decoration: none; font-weight: 600;">{{ $supplier->email }}</a>
                    @else
                        <span style="color: var(--text-muted);">N/A</span>
                    @endif
                </td>
            </tr>
            <tr>
                <td style="padding: 14px 0; color: var(--text-muted); font-weight: 600;">Address</td>
                <td style="padding: 14px 0; color: var(--text-dark); font-weight: 600; text-align: right;">{{ $supplier->address ?? 'N/A' }}</td>
            </tr>
        </table>
        </div>

    </div>

</div>
@endsection
