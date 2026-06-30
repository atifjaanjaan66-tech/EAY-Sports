@extends('admin.master')

@section('title', 'Add Builder Model')

@section('header', 'Add Builder Model')

@section('content')
    <div class="card border-0 shadow-sm rounded-3">
        <div class="card-body p-4">
            <form action="{{ route('admin.builder-models.store') }}" method="POST" enctype="multipart/form-data">
                @csrf
                <div class="mb-3">
                    <label class="form-label">Name</label>
                    <input type="text" name="name" class="form-control" required>
                </div>

                <div class="mb-3">
                    <label class="form-label">Category</label>
                    <select name="category_id" class="form-select" required>
                        <option value="">Select Category</option>
                        @foreach($categories as $category)
                            <option value="{{ $category->id }}">{{ $category->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="mb-3">
                    <label class="form-label">3D Model File (.glb)</label>
                    <input type="file" name="model_file" id="modelFileInput" class="form-control" accept=".glb" required>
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
                    <input type="checkbox" name="status" value="1" class="form-check-input" id="statusCheck" checked>
                    <label class="form-check-label" for="statusCheck">Active</label>
                </div>

                <button type="submit" class="btn btn-primary">Save Model</button>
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

            fileInput.addEventListener('change', function(e) {
                const file = e.target.files[0];
                if (!file) return;

                listContainer.innerHTML = '<div class="text-center py-4"><div class="spinner-border text-primary spinner-border-sm" role="status"></div><span class="ms-2">Parsing 3D Mesh layers...</span></div>';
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

                        const uniqueMeshes = Array.from(new Set(meshes));
                        listContainer.innerHTML = '';

                        if (uniqueMeshes.length === 0) {
                            listContainer.innerHTML = '<div class="text-muted small text-center">No customizable meshes found in this model file.</div>';
                            return;
                        }

                        uniqueMeshes.forEach(function(meshName) {
                            const friendlyName = meshName.replace(/_/g, ' ').replace(/\b\w/g, c => c.toUpperCase());
                            const html = `
                                <div class="row align-items-center mb-3 pb-2 border-bottom">
                                    <div class="col-md-5">
                                        <strong class="text-secondary small d-block">${meshName}</strong>
                                    </div>
                                    <div class="col-md-4">
                                        <input type="text" name="layers[${meshName}][display_name]" value="${friendlyName}" class="form-control form-control-sm" placeholder="Display Name">
                                    </div>
                                    <div class="col-md-3">
                                        <div class="form-check form-switch d-flex align-items-center gap-2">
                                            <input type="checkbox" name="layers[${meshName}][is_locked]" class="form-check-input animate-all" id="lock-${meshName}">
                                            <label class="form-check-label small text-danger" for="lock-${meshName}">🔒 Lock</label>
                                        </div>
                                    </div>
                                </div>
                            `;
                            listContainer.insertAdjacentHTML('beforeend', html);
                        });
                    }, function(error) {
                        console.error('Error parsing GLB:', error);
                        listContainer.innerHTML = '<div class="text-danger small">Error parsing GLB file. Make sure it is a valid glTF file.</div>';
                    });
                };
                reader.readAsArrayBuffer(file);
            });
        });
    </script>
@endsection
