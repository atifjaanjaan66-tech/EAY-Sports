@extends('admin.master')

@section('title', 'Edit Product')

@section('header', 'Edit Product: ' . $product->title)

@section('content')
    <form action="{{ route('admin.products.update', $product->id) }}" method="POST" enctype="multipart/form-data">
        @csrf
        @method('PUT')
        <div class="row g-4">
            <!-- Left Column: Main Content -->
            <div class="col-lg-8">
                <!-- General Info Card -->
                <div class="card border-0 shadow-sm rounded-3 mb-4">
                    <div class="card-header bg-white border-bottom py-3">
                        <h6 class="mb-0 fw-bold">General Information</h6>
                    </div>
                    <div class="card-body p-4">
                        <div class="mb-3">
                            <label for="title" class="form-label fw-medium">Product Title <span
                                    class="text-danger">*</span></label>
                            <input type="text" class="form-control @error('title') is-invalid @enderror" id="title"
                                name="title" value="{{ old('title', $product->title) }}" required>
                            @error('title')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="mb-3">
                            <label for="slug" class="form-label fw-medium">Slug <span
                                    class="text-danger">*</span></label>
                            <input type="text" class="form-control @error('slug') is-invalid @enderror" id="slug"
                                name="slug" value="{{ old('slug', $product->slug) }}" required>
                            <div id="slug-feedback" class="form-text">Changing this will alter the product's URL.</div>
                            @error('slug')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="mb-3">
                            <label for="short_description" class="form-label fw-medium">Short Description</label>
                            <textarea class="form-control @error('short_description') is-invalid @enderror" id="short_description"
                                name="short_description" rows="2">{{ old('short_description', $product->short_description) }}</textarea>
                            @error('short_description')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="mb-3">
                            <label for="description" class="form-label fw-medium">Full Description</label>
                            <textarea class="form-control @error('description') is-invalid @enderror" id="description" name="description"
                                rows="5">{{ old('description', $product->description) }}</textarea>
                            @error('description')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="mb-0">
                            <label for="features" class="form-label fw-medium">Product Features (one per line)</label>
                            <textarea class="form-control @error('features') is-invalid @enderror" id="features" name="features" rows="4" placeholder="Moisture-wicking fabric&#10;Breathable mesh panels&#10;Reinforced stitching">{{ old('features', is_array($product->features) ? implode("\n", $product->features) : '') }}</textarea>
                            <div class="form-text">Enter each feature on a new line.</div>
                            @error('features')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>
                </div>

                <!-- Pricing Card -->
                <div class="card border-0 shadow-sm rounded-3 mb-4">
                    <div class="card-header bg-white border-bottom py-3">
                        <h6 class="mb-0 fw-bold">Pricing</h6>
                    </div>
                    <div class="card-body p-4">
                        <div class="row">
                            <div class="col-md-6 mb-3 mb-md-0">
                                <label for="price" class="form-label fw-medium">Regular Price ($) <span
                                        class="text-danger">*</span></label>
                                <input type="number" step="0.01"
                                    class="form-control @error('price') is-invalid @enderror" id="price" name="price"
                                    value="{{ old('price', $product->price) }}" required>
                                @error('price')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            <div class="col-md-6">
                                <label for="sale_price" class="form-label fw-medium">Sale Price ($)</label>
                                <input type="number" step="0.01"
                                    class="form-control @error('sale_price') is-invalid @enderror" id="sale_price"
                                    name="sale_price" value="{{ old('sale_price', $product->sale_price) }}">
                                @error('sale_price')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Inventory Card -->
                <div class="card border-0 shadow-sm rounded-3 mb-4 mb-lg-0">
                    <div class="card-header bg-white border-bottom py-3">
                        <h6 class="mb-0 fw-bold">Inventory</h6>
                    </div>
                    <div class="card-body p-4">
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="sku" class="form-label fw-medium">SKU</label>
                                <input type="text" class="form-control @error('sku') is-invalid @enderror" id="sku"
                                    name="sku" value="{{ old('sku', $product->sku) }}">
                                @error('sku')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="stock" class="form-label fw-medium">Stock Quantity <span
                                        class="text-danger">*</span></label>
                                <input type="number" class="form-control @error('stock') is-invalid @enderror"
                                    id="stock" name="stock" value="{{ old('stock', $product->stock) }}" required>
                                @error('stock')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            <div class="col-12 mt-2">
                                <div class="form-check form-switch">
                                    <input class="form-check-input" type="checkbox" id="track_stock" name="track_stock"
                                        value="1" {{ old('track_stock', $product->track_stock) ? 'checked' : '' }}>
                                    <label class="form-check-label fw-medium" for="track_stock">Track Stock
                                        Quantity</label>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Right Column: Sidebar settings -->
            <div class="col-lg-4">
                <!-- Actions Card -->
                <div class="card border-0 shadow-sm rounded-3 mb-4">
                    <div class="card-header bg-white border-bottom py-3">
                        <h6 class="mb-0 fw-bold">Publish</h6>
                    </div>
                    <div class="card-body p-4">
                        <div class="mb-3">
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" id="status" name="status"
                                    value="1" {{ old('status', $product->status) ? 'checked' : '' }}>
                                <label class="form-check-label fw-medium" for="status">Active Status</label>
                            </div>
                        </div>
                        <div class="mb-4">
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" id="is_featured" name="is_featured"
                                    value="1" {{ old('is_featured', $product->is_featured) ? 'checked' : '' }}>
                                <label class="form-check-label fw-medium text-warning" for="is_featured"><i
                                        class="bi bi-star-fill me-1"></i> Featured Product</label>
                            </div>
                        </div>
                        <div class="d-flex gap-2">
                            <a href="{{ route('admin.products.index') }}" class="btn btn-light flex-grow-1">Cancel</a>
                            <button type="submit" class="btn btn-primary flex-grow-1" id="save-btn">
                                <i class="bi bi-save me-1"></i> Update
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Images Card -->
                <div class="card border-0 shadow-sm rounded-3 mb-4">
                    <div class="card-header bg-white border-bottom py-3">
                        <h6 class="mb-0 fw-bold">Images</h6>
                    </div>
                    <div class="card-body p-4">
                        <div class="mb-4">
                            <label for="featured_image" class="form-label fw-medium">Featured Image</label>
                            @if ($product->featured_image)
                                <div class="mb-2">
                                    <img src="{{ asset('storage/' . $product->featured_image) }}" alt="Featured Image"
                                        class="img-thumbnail" style="max-height: 150px;">
                                </div>
                            @endif
                            <input class="form-control @error('featured_image') is-invalid @enderror" type="file"
                                id="featured_image" name="featured_image" accept="image/*">
                            <div class="form-text">Upload a new image to replace the current one.</div>
                            @error('featured_image')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-medium">Gallery Images</label>
                            @if ($product->images->count() > 0)
                                <div class="d-flex flex-wrap gap-2 mb-3" id="gallery-container">
                                    @foreach ($product->images as $image)
                                        <div class="position-relative gallery-img-wrapper" id="img-{{ $image->id }}">
                                            <img src="{{ asset('storage/' . $image->image_path) }}" alt="Gallery Image"
                                                class="img-thumbnail"
                                                style="height: 80px; width: 80px; object-fit: cover;">
                                            <button type="button"
                                                class="btn btn-sm btn-danger position-absolute top-0 start-100 translate-middle rounded-circle p-1 d-flex align-items-center justify-content-center delete-gallery-img z-2"
                                                data-id="{{ $image->id }}" style="width: 24px; height: 24px;">
                                                <i class="bi bi-x"></i>
                                            </button>
                                        </div>
                                    @endforeach
                                </div>
                            @endif
                            <input class="form-control @error('gallery_images.*') is-invalid @enderror" type="file"
                                id="gallery_images" name="gallery_images[]" accept="image/*" multiple>
                            <div class="form-text">Upload additional images to the gallery.</div>
                            @error('gallery_images.*')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>
                </div>

                <!-- Categories Card -->
                <div class="card border-0 shadow-sm rounded-3 mb-4">
                    <div class="card-header bg-white border-bottom py-3">
                        <h6 class="mb-0 fw-bold">Categories <span class="text-danger">*</span></h6>
                    </div>
                    <div class="card-body p-4" style="max-height: 300px; overflow-y: auto;">
                        @if ($errors->has('categories'))
                            <div class="text-danger small mb-2">{{ $errors->first('categories') }}</div>
                        @endif

                        <div class="category-list">
                            @forelse($categories as $category)
                                <div class="form-check mb-2">
                                    <input class="form-check-input" type="checkbox" name="categories[]"
                                        value="{{ $category->id }}" id="cat_{{ $category->id }}"
                                        {{ (is_array(old('categories')) && in_array($category->id, old('categories'))) || in_array($category->id, $selectedCategories) ? 'checked' : '' }}>
                                    <label class="form-check-label fw-medium" for="cat_{{ $category->id }}">
                                        {{ $category->name }}
                                    </label>
                                </div>
                                @foreach ($category->subcategories as $child)
                                    <div class="form-check ms-3 mb-2">
                                        <input class="form-check-input" type="checkbox" name="categories[]"
                                            value="{{ $child->id }}" id="cat_{{ $child->id }}"
                                            {{ (is_array(old('categories')) && in_array($child->id, old('categories'))) || in_array($child->id, $selectedCategories) ? 'checked' : '' }}>
                                        <label class="form-check-label text-muted" for="cat_{{ $child->id }}">
                                            {{ $child->name }}
                                        </label>
                                    </div>
                                    @foreach ($child->subcategories as $subchild)
                                        <div class="form-check ms-5 mb-2">
                                            <input class="form-check-input" type="checkbox" name="categories[]"
                                                value="{{ $subchild->id }}" id="cat_{{ $subchild->id }}"
                                                {{ (is_array(old('categories')) && in_array($subchild->id, old('categories'))) || in_array($subchild->id, $selectedCategories) ? 'checked' : '' }}>
                                            <label class="form-check-label text-muted small"
                                                for="cat_{{ $subchild->id }}">
                                                {{ $subchild->name }}
                                            </label>
                                        </div>
                                    @endforeach
                                @endforeach
                            @empty
                                <div class="text-muted small">No categories found. Please create categories first.</div>
                            @endforelse
                        </div>
                    </div>
                </div>

            </div>
        </div>
    </form>
@endsection

@section('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const slugInput = document.getElementById('slug');
            const feedback = document.getElementById('slug-feedback');
            const saveBtn = document.getElementById('save-btn');
            let timeout = null;

            const productId = {{ $product->id }};

            slugInput.addEventListener('input', function() {
                checkSlug(this.value);
            });

            function checkSlug(slug) {
                clearTimeout(timeout);

                if (!slug) {
                    feedback.innerHTML = '<span class="text-danger">Slug is required.</span>';
                    saveBtn.disabled = true;
                    return;
                }

                feedback.innerHTML = '<span class="text-info">Checking availability...</span>';

                timeout = setTimeout(() => {
                    fetch(
                            `{{ route('admin.products.check-slug') }}?slug=${encodeURIComponent(slug)}&ignore_id=${productId}`)
                        .then(response => response.json())
                        .then(data => {
                            slugInput.value = data.slug;
                            if (data.exists) {
                                feedback.innerHTML =
                                    '<span class="text-danger"><i class="bi bi-x-circle"></i> Slug already exists!</span>';
                                slugInput.classList.add('is-invalid');
                                slugInput.classList.remove('is-valid');
                                saveBtn.disabled = true;
                            } else {
                                feedback.innerHTML =
                                    '<span class="text-success"><i class="bi bi-check-circle"></i> Slug is available!</span>';
                                slugInput.classList.add('is-valid');
                                slugInput.classList.remove('is-invalid');
                                saveBtn.disabled = false;
                            }
                        })
                        .catch(err => {
                            feedback.innerHTML =
                            '<span class="text-danger">Error checking slug.</span>';
                        });
                }, 500);
            }

            // Gallery Image Deletion
            const deleteButtons = document.querySelectorAll('.delete-gallery-img');
            deleteButtons.forEach(button => {
                button.addEventListener('click', function() {
                    if (confirm('Are you sure you want to delete this image?')) {
                        const imgId = this.getAttribute('data-id');
                        const wrapper = document.getElementById('img-' + imgId);

                        fetch(`/admin/products/gallery-image/${imgId}`, {
                                method: 'DELETE',
                                headers: {
                                    'X-CSRF-TOKEN': '{{ csrf_token() }}',
                                    'Accept': 'application/json'
                                }
                            })
                            .then(response => response.json())
                            .then(data => {
                                if (data.success) {
                                    wrapper.remove();
                                } else {
                                    alert('Failed to delete image.');
                                }
                            })
                            .catch(error => {
                                console.error('Error:', error);
                                alert('Error deleting image.');
                            });
                    }
                });
            });
        });
    </script>
@endsection
