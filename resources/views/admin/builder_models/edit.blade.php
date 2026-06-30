@extends('admin.master')

@section('title', 'Edit Builder Model')

@section('header', 'Edit Builder Model')

@section('content')
    <div class="card border-0 shadow-sm rounded-3">
        <div class="card-body p-4">
            <form action="{{ route('admin.builder-models.update', $builderModel->id) }}" method="POST" enctype="multipart/form-data">
                @csrf
                @method('PUT')
                <div class="mb-3">
                    <label class="form-label">Name</label>
                    <input type="text" name="name" class="form-control" value="{{ $builderModel->name }}" required>
                </div>

                <div class="mb-3">
                    <label class="form-label">Category</label>
                    <select name="category_id" class="form-select" required>
                        <option value="">Select Category</option>
                        @foreach($categories as $category)
                            <option value="{{ $category->id }}" {{ $builderModel->category_id == $category->id ? 'selected' : '' }}>{{ $category->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="mb-3">
                    <label class="form-label">3D Model File (.glb)</label>
                    <input type="file" name="model_file" id="modelFileInput" class="form-control" accept=".glb">
                    @if($builderModel->model_url)
                        <small class="text-muted d-block mt-1">Current file: {{ basename($builderModel->model_url) }}</small>
                    @endif
                </div>

                <!-- Container for dynamic layers config -->
                <div id="layers-config-section" class="mb-4 d-none shadow-sm p-4 border rounded bg-light">
                    <h5 class="border-bottom pb-2 mb-3 text-dark fw-bold">3D Model Layers & Mesh Customization</h5>
                    <p class="text-muted small">Give layers client-friendly names and toggle Lock to prevent users from altering them in the builder.</p>
                    <div id="layers-list-container" style="max-height: 400px; overflow-y: auto;" class="p-3 border rounded bg-white">
                        <!-- Dynamically filled -->
                    </div>
                </div>

                <div class="mb-3 form-check">
                    <input type="checkbox" name="status" value="1" class="form-check-input" id="statusCheck" {{ $builderModel->status ? 'checked' : '' }}>
                    <label class="form-check-label" for="statusCheck">Active</label>
                </div>

                <button type="submit" class="btn btn-primary">Update Model</button>
                <a href="{{ route('admin.builder-models.index') }}" class="btn btn-secondary">Cancel</a>
            </form>
        </div>
    </div>

    <!-- Load ThreeJS & GLTFLoader CDN -->
    <script src="https://cdn.jsdelivr.net/npm/three@0.128.0/build/three.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/three@0.128.0/examples/js/loaders/GLTFLoader.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const loader = new THREE.GLTFLoader();
            const fileInput = document.getElementById('modelFileInput');
            const container = document.getElementById('layers-config-section');
            const listContainer = document.getElementById('layers-list-container');
            const existingMetadata = @json($builderModel->layers_metadata ?? (object)[]);
            const currentModelUrl = '{{ $builderModel->model_url }}';

            function parseAndRenderGLTF(uniqueMeshes) {
                listContainer.innerHTML = '';
                if (uniqueMeshes.length === 0) {
                    listContainer.innerHTML = '<div class="text-muted small text-center">No customizable meshes found in this model.</div>';
                    return;
                }

                uniqueMeshes.forEach(function(meshName) {
                    const meta = existingMetadata[meshName] || {};
                    const displayName = meta.display_name || meshName.replace(/_/g, ' ').replace(/\b\w/g, c => c.toUpperCase());
                    const isLocked = !!meta.is_locked;

                    const html = `
                        <div class="row align-items-center mb-3 pb-2 border-bottom">
                            <div class="col-md-5">
                                <strong class="text-secondary small d-block">${meshName}</strong>
                            </div>
                            <div class="col-md-4">
                                <input type="text" name="layers[${meshName}][display_name]" value="${displayName}" class="form-control form-control-sm" placeholder="Display Name">
                            </div>
                            <div class="col-md-3">
                                <div class="form-check form-switch d-flex align-items-center gap-2">
                                    <input type="checkbox" name="layers[${meshName}][is_locked]" class="form-check-input" id="lock-${meshName}" ${isLocked ? 'checked' : ''}>
                                    <label class="form-check-label small text-danger" for="lock-${meshName}">🔒 Lock</label>
                                </div>
                            </div>
                        </div>
                    `;
                    listContainer.insertAdjacentHTML('beforeend', html);
                });
            }

            // Load on initialization if model URL exists
            if (currentModelUrl) {
                container.classList.remove('d-none');
                listContainer.innerHTML = '<div class="text-center py-4"><div class="spinner-border text-primary spinner-border-sm" role="status"></div><span class="ms-2">Loading current 3D model layers...</span></div>';
                
                loader.load(currentModelUrl, function(gltf) {
                    const meshes = [];
                    gltf.scene.traverse(function(child) {
                        if (child.isMesh && child.name) {
                            meshes.push(child.name);
                        }
                    });
                    parseAndRenderGLTF(Array.from(new Set(meshes)));
                }, undefined, function(error) {
                    console.error('Error loading current GLB:', error);
                    listContainer.innerHTML = '<div class="text-danger small">Error loading current model file from storage.</div>';
                });
            }

            // Handle file upload changes
            fileInput.addEventListener('change', function(e) {
                const file = e.target.files[0];
                if (!file) return;

                listContainer.innerHTML = '<div class="text-center py-4"><div class="spinner-border text-primary spinner-border-sm" role="status"></div><span class="ms-2">Parsing selected 3D Mesh layers...</span></div>';
                container.classList.remove('d-none');

                const reader = new FileReader();
                reader.onload = function(evt) {
                    const arrayBuffer = evt.target.result;
                    loader.parse(arrayBuffer, '', function(gltf) {
                        const meshes = [];
                        gltf.scene.traverse(function(child) {
                            if (child.isMesh && child.name) {
                                meshes.push(child.name);
                            }
                        });
                        parseAndRenderGLTF(Array.from(new Set(meshes)));
                    }, function(error) {
                        console.error('Error parsing uploaded GLB:', error);
                        listContainer.innerHTML = '<div class="text-danger small">Error parsing selected GLB file. Make sure it is valid.</div>';
                    });
                };
                reader.readAsArrayBuffer(file);
            });
        });
    </script>
@endsection
