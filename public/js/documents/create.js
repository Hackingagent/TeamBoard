/**
 * TeamBoard — Multi-File Upload & Targeted Sharing (public/js/documents/create.js)
 * - Toggle Company-Wide vs Targeted (Departments, Roles, Staff) sharing
 * - Live filter for specific staff list
 * - Multi-file drag-and-drop accumulator with per-file remove & validation (10 MB / allowed types)
 */
document.addEventListener('DOMContentLoaded', function () {
    var form = document.getElementById('documentUploadForm');
    var dropzone = document.getElementById('fileDropzone');
    var fileInput = document.getElementById('documentFileInput');
    var fileListEl = document.getElementById('selectedFilesList');
    var errorEl = document.getElementById('fileError');
    var shareErrorEl = form ? form.querySelector('[data-aud-error]') : null;
    var targetedPanel = document.getElementById('targetedSharePanel');
    var scopeRadios = document.querySelectorAll('input[name="share_scope"]');
    var staffSearch = document.getElementById('shareStaffSearch');

    var allowedExtensions = ['pdf', 'docx', 'xlsx', 'pptx', 'png', 'jpg', 'jpeg'];
    var maxBytes = 10 * 1024 * 1024; // 10 MB per file
    var selectedFiles = [];

    // 1. Sharing Scope Toggle
    function syncSharePanel() {
        var selected = document.querySelector('input[name="share_scope"]:checked');
        if (!targetedPanel) return;
        targetedPanel.hidden = !selected || selected.value !== 'targeted';
    }

    scopeRadios.forEach(function (radio) {
        radio.addEventListener('change', syncSharePanel);
    });
    syncSharePanel();

    if (staffSearch) {
        staffSearch.addEventListener('input', function () {
            var q = staffSearch.value.trim().toLowerCase();
            document.querySelectorAll('#shareStaffList [data-share-staff]').forEach(function (item) {
                var txt = item.getAttribute('data-share-staff') || '';
                item.style.display = !q || txt.includes(q) ? '' : 'none';
            });
        });
    }

    // 2. Multi-File Accumulator & Renderer
    function formatSize(bytes) {
        if (bytes < 1024) return bytes + ' B';
        if (bytes < 1048576) return (bytes / 1024).toFixed(1) + ' KB';
        return (bytes / 1048576).toFixed(2) + ' MB';
    }

    function syncInputFiles() {
        if (!fileInput || typeof DataTransfer === 'undefined') return;
        var dt = new DataTransfer();
        selectedFiles.forEach(function (f) { dt.items.add(f); });
        fileInput.files = dt.files;
    }

    function renderFileList() {
        if (!fileListEl) return;
        fileListEl.innerHTML = '';

        selectedFiles.forEach(function (file, index) {
            var ext = (file.name.split('.').pop() || 'file').toLowerCase();
            var li = document.createElement('li');
            li.className = 'da-selected-file-row';

            var meta = document.createElement('div');
            meta.className = 'da-selected-file-meta';

            var extBadge = document.createElement('span');
            extBadge.className = 'da-selected-file-ext';
            extBadge.textContent = ext;

            var nameSpan = document.createElement('span');
            nameSpan.textContent = file.name + ' (' + formatSize(file.size) + ')';

            meta.appendChild(extBadge);
            meta.appendChild(nameSpan);

            var removeBtn = document.createElement('button');
            removeBtn.type = 'button';
            removeBtn.className = 'da-selected-file-remove';
            removeBtn.setAttribute('aria-label', 'Remove ' + file.name);
            removeBtn.innerHTML = '&times;';
            removeBtn.addEventListener('click', function () {
                selectedFiles.splice(index, 1);
                syncInputFiles();
                renderFileList();
            });

            li.appendChild(meta);
            li.appendChild(removeBtn);
            fileListEl.appendChild(li);
        });
    }

    function addFiles(incoming) {
        if (!incoming || incoming.length === 0) return;
        var errors = [];

        Array.from(incoming).forEach(function (file) {
            var ext = (file.name.split('.').pop() || '').toLowerCase();
            if (!allowedExtensions.includes(ext)) {
                errors.push(file.name + ': unsupported file type (.' + ext + ')');
                return;
            }
            if (file.size > maxBytes) {
                errors.push(file.name + ': exceeds 10 MB (' + formatSize(file.size) + ')');
                return;
            }
            var duplicate = selectedFiles.some(function (f) {
                return f.name === file.name && f.size === file.size;
            });
            if (!duplicate) {
                selectedFiles.push(file);
            }
        });

        if (errorEl) {
            errorEl.textContent = errors.join(' | ');
        }

        syncInputFiles();
        renderFileList();
    }

    if (dropzone && fileInput) {
        dropzone.addEventListener('click', function () {
            fileInput.click();
        });

        dropzone.addEventListener('keydown', function (event) {
            if (event.key === 'Enter' || event.key === ' ') {
                event.preventDefault();
                fileInput.click();
            }
        });

        ['dragenter', 'dragover'].forEach(function (evtName) {
            dropzone.addEventListener(evtName, function (event) {
                event.preventDefault();
                dropzone.classList.add('is-dragover');
            });
        });

        ['dragleave', 'drop'].forEach(function (evtName) {
            dropzone.addEventListener(evtName, function (event) {
                event.preventDefault();
                dropzone.classList.remove('is-dragover');
            });
        });

        dropzone.addEventListener('drop', function (event) {
            if (event.dataTransfer && event.dataTransfer.files) {
                addFiles(event.dataTransfer.files);
            }
        });

        fileInput.addEventListener('change', function () {
            addFiles(fileInput.files);
        });
    }

    // 3. Submit Validation
    if (form) {
        form.addEventListener('submit', function (event) {
            var hasError = false;
            var titleEl = document.getElementById('title');
            var categoryEl = document.getElementById('category');
            var scope = document.querySelector('input[name="share_scope"]:checked');

            document.getElementById('titleError').textContent = '';
            document.getElementById('categoryError').textContent = '';
            if (shareErrorEl) shareErrorEl.textContent = '';
            if (errorEl) errorEl.textContent = '';

            if (!titleEl || !titleEl.value.trim()) {
                document.getElementById('titleError').textContent = 'Document title is required.';
                hasError = true;
            }

            if (!categoryEl || !categoryEl.value) {
                document.getElementById('categoryError').textContent = 'Please select a category.';
                hasError = true;
            }

            if (scope && scope.value === 'targeted') {
                var anyTarget = form.querySelectorAll(
                    'input[name="department_ids[]"]:checked, input[name="roles[]"]:checked, input[name="staff_ids[]"]:checked'
                ).length > 0;
                if (!anyTarget) {
                    if (shareErrorEl) shareErrorEl.textContent = 'Select at least one department, role, or staff member.';
                    hasError = true;
                }
            }

            if (selectedFiles.length === 0) {
                if (errorEl) errorEl.textContent = 'Please attach at least one file.';
                hasError = true;
            }

            if (hasError) event.preventDefault();
        });
    }
});
