/**
 * TeamBoard — Edit Document Interactions (public/js/documents/edit.js)
 * - Highlight existing files marked for removal
 * - Multi-file drag-and-drop accumulator for adding new attachments
 * - Client-side validation
 */
document.addEventListener('DOMContentLoaded', function () {
    var form = document.getElementById('editDocumentForm');
    var dropzone = document.getElementById('editFileDropzone');
    var fileInput = document.getElementById('editDocFileInput');
    var newListEl = document.getElementById('editNewFilesList');
    var errorEl = document.getElementById('errEditDocFiles');

    var allowedExtensions = ['pdf', 'docx', 'xlsx', 'pptx', 'png', 'jpg', 'jpeg'];
    var maxBytes = 10 * 1024 * 1024;
    var addedFiles = [];

    // 1. Mark existing files for removal
    document.querySelectorAll('[data-remove-file-cb]').forEach(function (cb) {
        cb.addEventListener('change', function () {
            var row = cb.closest('[data-existing-file-row]');
            if (row) row.classList.toggle('is-removing', cb.checked);
        });
    });

    // 2. Add More Files Dropzone
    function formatSize(bytes) {
        if (bytes < 1024) return bytes + ' B';
        if (bytes < 1048576) return (bytes / 1024).toFixed(1) + ' KB';
        return (bytes / 1048576).toFixed(2) + ' MB';
    }

    function syncInput() {
        if (!fileInput || typeof DataTransfer === 'undefined') return;
        var dt = new DataTransfer();
        addedFiles.forEach(function (f) { dt.items.add(f); });
        fileInput.files = dt.files;
    }

    function renderAdded() {
        if (!newListEl) return;
        newListEl.innerHTML = '';
        addedFiles.forEach(function (file, idx) {
            var li = document.createElement('li');
            li.className = 'doc-edit-new-row';
            li.innerHTML = '<span><strong>' + file.name + '</strong> (' + formatSize(file.size) + ')</span>';

            var btn = document.createElement('button');
            btn.type = 'button';
            btn.className = 'doc-edit-new-remove';
            btn.innerHTML = '&times;';
            btn.setAttribute('aria-label', 'Remove ' + file.name);
            btn.addEventListener('click', function () {
                addedFiles.splice(idx, 1);
                syncInput();
                renderAdded();
            });

            li.appendChild(btn);
            newListEl.appendChild(li);
        });
    }

    function handleIncoming(files) {
        if (!files || !files.length) return;
        var errs = [];
        Array.from(files).forEach(function (file) {
            var ext = (file.name.split('.').pop() || '').toLowerCase();
            if (!allowedExtensions.includes(ext)) {
                errs.push(file.name + ': unsupported extension');
                return;
            }
            if (file.size > maxBytes) {
                errs.push(file.name + ': exceeds 10 MB');
                return;
            }
            if (!addedFiles.some(function (f) { return f.name === file.name && f.size === file.size; })) {
                addedFiles.push(file);
            }
        });
        if (errorEl) errorEl.textContent = errs.join(' | ');
        syncInput();
        renderAdded();
    }

    if (dropzone && fileInput) {
        dropzone.addEventListener('click', function () { fileInput.click(); });
        ['dragenter', 'dragover'].forEach(function (e) {
            dropzone.addEventListener(e, function (ev) {
                ev.preventDefault();
                dropzone.classList.add('is-dragover');
            });
        });
        ['dragleave', 'drop'].forEach(function (e) {
            dropzone.addEventListener(e, function (ev) {
                ev.preventDefault();
                dropzone.classList.remove('is-dragover');
            });
        });
        dropzone.addEventListener('drop', function (ev) {
            if (ev.dataTransfer && ev.dataTransfer.files) handleIncoming(ev.dataTransfer.files);
        });
        fileInput.addEventListener('change', function () { handleIncoming(fileInput.files); });
    }

    if (form) {
        form.addEventListener('submit', function (event) {
            var titleEl = document.getElementById('edit_doc_title');
            var audErr = form.querySelector('[data-aud-error]');
            var scope = form.querySelector('input[name="share_scope"]:checked');
            var hasError = false;

            document.getElementById('errEditDocTitle').textContent = '';
            if (audErr) audErr.textContent = '';

            if (!titleEl || !titleEl.value.trim()) {
                document.getElementById('errEditDocTitle').textContent = 'Document title is required.';
                hasError = true;
            }

            if (scope && scope.value === 'targeted') {
                var anyTarget = form.querySelectorAll(
                    'input[name="department_ids[]"]:checked, input[name="roles[]"]:checked, input[name="staff_ids[]"]:checked'
                ).length > 0;
                if (!anyTarget) {
                    if (audErr) audErr.textContent = 'Check at least one audience section and select a target.';
                    hasError = true;
                }
            }

            if (hasError) event.preventDefault();
        });
    }
});

