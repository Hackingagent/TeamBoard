/**
 * TeamBoard — Upload Document Interactions (public/js/documents/create.js)
 * - Drag-and-drop file selection & preview
 * - Client-side extension & file size (10 MB) validation
 */
document.addEventListener('DOMContentLoaded', function () {
    var form = document.getElementById('documentUploadForm');
    var dropzone = document.getElementById('fileDropzone');
    var fileInput = document.getElementById('documentFileInput');
    var preview = document.getElementById('filePreview');
    var errorEl = document.getElementById('fileError');

    var allowedExtensions = ['pdf', 'docx', 'xlsx', 'pptx', 'png', 'jpg', 'jpeg'];
    var maxBytes = 10 * 1024 * 1024; // 10 MB

    function formatSize(bytes) {
        if (bytes < 1024) return bytes + ' B';
        if (bytes < 1048576) return (bytes / 1024).toFixed(1) + ' KB';
        return (bytes / 1048576).toFixed(2) + ' MB';
    }

    function validateFile(file) {
        if (!file) {
            return 'Please select a document to upload.';
        }
        var ext = (file.name.split('.').pop() || '').toLowerCase();
        if (!allowedExtensions.includes(ext)) {
            return 'Unsupported file type (.' + ext + '). Allowed: .pdf, .docx, .xlsx, .pptx, .png, .jpg';
        }
        if (file.size > maxBytes) {
            return 'File exceeds the 10 MB limit (' + formatSize(file.size) + ').';
        }
        return '';
    }

    function handleFile(file) {
        if (!errorEl || !preview) return;
        var error = validateFile(file);
        if (error) {
            errorEl.textContent = error;
            preview.textContent = '';
            if (fileInput) fileInput.value = '';
            return;
        }
        errorEl.textContent = '';
        preview.textContent = 'Selected: ' + file.name + ' (' + formatSize(file.size) + ')';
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
            var files = event.dataTransfer ? event.dataTransfer.files : null;
            if (files && files.length > 0) {
                fileInput.files = files;
                handleFile(files[0]);
            }
        });

        fileInput.addEventListener('change', function () {
            if (fileInput.files && fileInput.files.length > 0) {
                handleFile(fileInput.files[0]);
            }
        });
    }

    if (form && fileInput) {
        form.addEventListener('submit', function (event) {
            var file = fileInput.files && fileInput.files[0];
            var error = validateFile(file);
            if (error) {
                event.preventDefault();
                if (errorEl) errorEl.textContent = error;
            }
        });
    }
});
