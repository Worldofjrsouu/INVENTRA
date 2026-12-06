@extends('layouts.app')

@section('title', 'Categories')

@section('content')
<div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:12px; margin-bottom:20px;">
    <div>
        <h1 style="margin:0; font-size:24px; font-weight:800;">Supplement Categories</h1>
        <p style="margin:4px 0 0; color:var(--text-muted); font-size:14px;">Organize gym supplements into normalized categories.</p>
    </div>
    <button type="button" onclick="openAddCategoryModal()" class="btn btn-primary" style="padding:10px 16px; border-radius:8px; font-weight:700; cursor:pointer;">
        + Add Category
    </button>
</div>

@if(session('success'))
    <div style="padding:12px 16px; border-radius:8px; background:#dcfce7; color:#166534; margin-bottom:16px; font-weight:600;">
        {{ session('success') }}
    </div>
@endif

@if($errors->any())
    <div style="padding:12px 16px; border-radius:8px; background:#fee2e2; color:#991b1b; margin-bottom:16px;">
        <ul style="margin:0; padding-left:18px;">
            @foreach($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

<div style="background:var(--card-bg); border:1px solid var(--border); border-radius:12px; padding:16px; margin-bottom:16px;">
    <form method="GET" action="{{ route('categories.index') }}" style="display:flex; gap:10px; flex-wrap:wrap;">
        <input type="text" name="search" value="{{ $search }}" placeholder="Search categories..."
            style="flex:1; min-width:220px; padding:10px 12px; border:1px solid var(--border); border-radius:8px; background:var(--background); color:var(--text);">
        <button type="submit" style="padding:10px 16px; border-radius:8px; border:1px solid var(--border); background:var(--navy); color:#fff; font-weight:600; cursor:pointer;">Search</button>
        @if($search !== '')
            <a href="{{ route('categories.index') }}" style="padding:10px 14px; border-radius:8px; border:1px solid var(--border); text-decoration:none; color:var(--text);">Clear</a>
        @endif
    </form>
</div>

<div style="background:var(--card-bg); border:1px solid var(--border); border-radius:12px; overflow-x:auto;">
    <table style="width:100%; border-collapse:collapse; font-size:14px;">
        <thead>
            <tr style="border-bottom:1px solid var(--border); text-align:left;">
                <th style="padding:12px 16px;">Name</th>
                <th style="padding:12px 16px;">Slug</th>
                <th style="padding:12px 16px;">Description</th>
                <th style="padding:12px 16px;">Products</th>
                <th style="padding:12px 16px; text-align:right;">Actions</th>
            </tr>
        </thead>
        <tbody>
            @forelse($categories as $category)
                <tr style="border-bottom:1px solid var(--border);">
                    <td style="padding:12px 16px; font-weight:700;">{{ $category->name }}</td>
                    <td style="padding:12px 16px; color:var(--text-muted); font-family:monospace;">{{ $category->slug }}</td>
                    <td style="padding:12px 16px; color:var(--text-muted);">{{ $category->description ?: '—' }}</td>
                    <td style="padding:12px 16px;">{{ $category->products_count }}</td>
                    <td style="padding:12px 16px; text-align:right; white-space:nowrap;">
                        <button type="button"
                            onclick='openEditCategoryModal(@json($category->id), @json($category->name), @json($category->description ?? ""))'
                            style="padding:6px 12px; border-radius:6px; border:1px solid var(--border); background:transparent; color:var(--text); cursor:pointer; margin-right:6px;">
                            Edit
                        </button>
                        <form action="{{ route('categories.destroy', $category) }}" method="POST" style="display:inline;" onsubmit="return confirm('Delete this category?');">
                            @csrf
                            @method('DELETE')
                            <button type="submit" style="padding:6px 12px; border-radius:6px; border:1px solid #fecaca; background:#fee2e2; color:#991b1b; cursor:pointer;">
                                Delete
                            </button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="5" style="padding:24px; text-align:center; color:var(--text-muted);">No categories found.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>

@if($categories->hasPages())
    <div style="margin-top:16px;">
        {{ $categories->links() }}
    </div>
@endif

{{-- Add Category Modal --}}
<div id="addCategoryModal" style="display:none; position:fixed; inset:0; z-index:2000; background:rgba(15,23,42,0.6); align-items:center; justify-content:center;">
    <div style="background:var(--card-bg); border:1px solid var(--border); border-radius:12px; width:95%; max-width:460px; padding:24px;">
        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:16px;">
            <h3 style="margin:0;">Add Category</h3>
            <button type="button" onclick="closeAddCategoryModal()" style="background:none; border:none; font-size:22px; cursor:pointer; color:var(--text-muted);">&times;</button>
        </div>
        <form action="{{ route('categories.store') }}" method="POST">
            @csrf
            <div style="margin-bottom:14px;">
                <label style="display:block; font-weight:600; margin-bottom:6px;">Category Name *</label>
                <input type="text" name="name" required maxlength="255" style="width:100%; padding:10px; border:1px solid var(--border); border-radius:8px; background:var(--background); color:var(--text);">
            </div>
            <div style="margin-bottom:18px;">
                <label style="display:block; font-weight:600; margin-bottom:6px;">Description</label>
                <input type="text" name="description" maxlength="255" style="width:100%; padding:10px; border:1px solid var(--border); border-radius:8px; background:var(--background); color:var(--text);">
            </div>
            <div style="display:flex; justify-content:flex-end; gap:10px;">
                <button type="button" onclick="closeAddCategoryModal()" style="padding:10px 16px; border-radius:8px; border:1px solid var(--border); background:transparent; color:var(--text); cursor:pointer;">Cancel</button>
                <button type="submit" style="padding:10px 16px; border-radius:8px; border:none; background:var(--primary); color:#fff; font-weight:700; cursor:pointer;">Save Category</button>
            </div>
        </form>
    </div>
</div>

{{-- Edit Category Modal --}}
<div id="editCategoryModal" style="display:none; position:fixed; inset:0; z-index:2000; background:rgba(15,23,42,0.6); align-items:center; justify-content:center;">
    <div style="background:var(--card-bg); border:1px solid var(--border); border-radius:12px; width:95%; max-width:460px; padding:24px;">
        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:16px;">
            <h3 style="margin:0;">Edit Category</h3>
            <button type="button" onclick="closeEditCategoryModal()" style="background:none; border:none; font-size:22px; cursor:pointer; color:var(--text-muted);">&times;</button>
        </div>
        <form id="editCategoryForm" method="POST">
            @csrf
            @method('PUT')
            <div style="margin-bottom:14px;">
                <label style="display:block; font-weight:600; margin-bottom:6px;">Category Name *</label>
                <input type="text" id="editCategoryName" name="name" required maxlength="255" style="width:100%; padding:10px; border:1px solid var(--border); border-radius:8px; background:var(--background); color:var(--text);">
            </div>
            <div style="margin-bottom:18px;">
                <label style="display:block; font-weight:600; margin-bottom:6px;">Description</label>
                <input type="text" id="editCategoryDescription" name="description" maxlength="255" style="width:100%; padding:10px; border:1px solid var(--border); border-radius:8px; background:var(--background); color:var(--text);">
            </div>
            <div style="display:flex; justify-content:flex-end; gap:10px;">
                <button type="button" onclick="closeEditCategoryModal()" style="padding:10px 16px; border-radius:8px; border:1px solid var(--border); background:transparent; color:var(--text); cursor:pointer;">Cancel</button>
                <button type="submit" style="padding:10px 16px; border-radius:8px; border:none; background:var(--primary); color:#fff; font-weight:700; cursor:pointer;">Update Category</button>
            </div>
        </form>
    </div>
</div>

<script>
    function openAddCategoryModal() {
        document.getElementById('addCategoryModal').style.display = 'flex';
    }
    function closeAddCategoryModal() {
        document.getElementById('addCategoryModal').style.display = 'none';
    }
    function openEditCategoryModal(id, name, description) {
        document.getElementById('editCategoryForm').action = "{{ url('/categories') }}/" + id;
        document.getElementById('editCategoryName').value = name;
        document.getElementById('editCategoryDescription').value = description || '';
        document.getElementById('editCategoryModal').style.display = 'flex';
    }
    function closeEditCategoryModal() {
        document.getElementById('editCategoryModal').style.display = 'none';
    }
</script>
@endsection
