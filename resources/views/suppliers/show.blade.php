@extends('layouts.app')

@section('content')
<div class="container" style="max-width: 800px; margin: 30px auto; padding: 20px;">

    <div style="margin-bottom: 20px;">
        <a href="{{ route('suppliers.index') }}" style="color: #2563eb; text-decoration: none; font-weight: 600; font-size: 16px; display: inline-flex; align-items: center; gap: 6px;">
            <i data-lucide="arrow-left" style="width: 16px; height: 16px;"></i> Back to Suppliers
        </a>
    </div>

    <div class="card" style="background: var(--card-bg); border-radius: 14px; padding: 28px; box-shadow: 0 2px 10px rgba(0, 0, 0, 0.04); border: 1px solid var(--border);">

        <div style="display: flex; justify-content: space-between; align-items: flex-start; flex-wrap: wrap; gap: 15px; margin-bottom: 24px; padding-bottom: 18px; border-bottom: 1px solid var(--border);">
            <div>
                <h1 style="font-size: 30px; font-weight: 700; color: var(--text-dark); margin: 0 0 6px 0;">{{ $supplier->supplier_name }}</h1>
                <span style="font-size: 13px; color: var(--text-muted);">
                    Supplier ID: #{{ $supplier->id }}
                </span>
            </div>

            <div style="display: flex; gap: 10px; flex-wrap: wrap;">
                <a href="{{ route('suppliers.edit', $supplier->id) }}" style="display: inline-flex; align-items: center; gap: 6px; background: #2563eb; color: white; padding: 10px 18px; border-radius: 8px; text-decoration: none; font-weight: 600; font-size: 13px;">
                    <i data-lucide="edit" style="width: 15px; height: 15px;"></i> Edit
                </a>

                <form action="{{ route('suppliers.destroy', $supplier->id) }}" method="POST" onsubmit="return confirm('Are you sure you want to delete this supplier?');" style="display: inline;">
                    @csrf
                    @method('DELETE')
                    <button type="submit" style="display: inline-flex; align-items: center; gap: 6px; background: #fee2e2; color: #dc2626; border: 1px solid #fecaca; padding: 10px 16px; border-radius: 8px; cursor: pointer; font-weight: 600; font-size: 13px;">
                        <i data-lucide="trash-2" style="width: 15px; height: 15px;"></i> Delete
                    </button>
                </form>
            </div>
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
