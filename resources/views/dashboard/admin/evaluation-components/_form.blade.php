
@php
    $isEditing = $component !== null;

    $formAction = $isEditing
        ? route('dashboard.admin.evaluation-components.update', $component)
        : route('dashboard.admin.evaluation-components.store');
@endphp

<form method="POST" action="{{ $formAction }}">
    @csrf

    @if ($isEditing)
        @method('PUT')
    @endif

    <div class="mb-3">
        <label for="name" class="form-label fw-semibold">
            Nama Komponen <span class="text-danger">*</span>
        </label>

        <input id="name"
               name="name"
               type="text"
               maxlength="120"
               value="{{ old('name', $component?->name) }}"
               class="form-control @error('name') is-invalid @enderror"
               required>

        @error('name')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>

    <div class="mb-3">
        <label for="description" class="form-label fw-semibold">
            Deskripsi Komponen
        </label>

        <textarea id="description"
                  name="description"
                  rows="4"
                  maxlength="5000"
                  class="form-control @error('description') is-invalid @enderror"
                  placeholder="Jelaskan aspek yang dinilai...">{{ old('description', $component?->description) }}</textarea>

        @error('description')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>

    <div class="row g-3">
        <div class="col-12 col-md-6">
            <label for="weight" class="form-label fw-semibold">
                Bobot (%) <span class="text-danger">*</span>
            </label>

            <input id="weight"
                   name="weight"
                   type="number"
                   min="0.01"
                   max="100"
                   step="0.01"
                   value="{{ old('weight', $component?->weight) }}"
                   class="form-control @error('weight') is-invalid @enderror"
                   required>

            @error('weight')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror

            <div class="form-text">
                Masukkan nilai lebih dari 0 hingga 100, maksimal dua desimal.
            </div>
        </div>

        <div class="col-12 col-md-6">
            <label for="sort_order" class="form-label fw-semibold">
                Urutan Tampilan
            </label>

            <input id="sort_order"
                   name="sort_order"
                   type="number"
                   min="0"
                   max="65535"
                   step="1"
                   value="{{ old('sort_order', $component?->sort_order ?? 0) }}"
                   class="form-control @error('sort_order') is-invalid @enderror">

            @error('sort_order')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>
    </div>

    <div class="alert alert-info border-0 mt-4">
        Total bobot komponen aktif tidak wajib 100% saat menyimpan perubahan.
        Namun, evaluasi baru hanya dapat dimulai setelah total seluruh
        komponen aktif tepat 100%.
    </div>

    <div class="d-flex flex-wrap gap-2">
        <button type="submit" class="btn btn-primary">
            {{ $isEditing ? 'Simpan Perubahan' : 'Simpan Komponen' }}
        </button>

        <a href="{{ route('dashboard.admin.evaluation-components.index') }}"
           class="btn btn-outline-secondary">
            Batal
        </a>
    </div>
</form>
