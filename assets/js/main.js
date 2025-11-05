document.addEventListener('DOMContentLoaded', () => {
    const uploadForm = document.getElementById('upload-form');
    const fileInput = document.getElementById('fileToUpload');
    const messageContainer = document.getElementById('status-message');
    const progressBar = document.getElementById('progress-container');
    const progressBarInner = document.getElementById('progress-bar');
    const fileListBody = document.getElementById('file-list');
    const quotaText = document.getElementById('quota-usage-text');

    uploadForm.addEventListener('submit', async (e) => {
        e.preventDefault();
        if (!fileInput.files.length) {
            showMessage('Por favor, selecciona un archivo.', 'error');
            return;
        }

        const file = fileInput.files[0];
        const formData = new FormData();
        formData.append('file', file);

        showMessage('', 'success');
        progressBar.classList.remove('hidden');
        progressBarInner.style.width = '0%';

        const xhr = new XMLHttpRequest();
        xhr.open('POST', 'api/upload.php', true);

        xhr.upload.onprogress = (event) => {
            if (event.lengthComputable) {
                const percentComplete = (event.loaded / event.total) * 100;
                progressBarInner.style.width = percentComplete + '%';
            }
        };

        xhr.onload = () => {
            progressBarInner.style.width = '100%';
            if (xhr.status >= 200 && xhr.status < 300) {
                const data = JSON.parse(xhr.responseText);
                if (data.success) {
                    showMessage(data.message, 'success');
                    loadFiles();
                    uploadForm.reset();
                } else {
                    showMessage(data.error || 'Ocurrió un error desconocido.', 'error');
                }
            } else {
                try {
                    const errData = JSON.parse(xhr.responseText);
                    showMessage(errData.error, 'error');
                } catch (e) {
                    showMessage('Error del servidor: ' + xhr.status, 'error');
                }
            }

            setTimeout(() => {
                progressBar.classList.add('hidden');
            }, 2000);
        };

        xhr.onerror = () => {
            showMessage('Error de red al intentar subir el archivo.', 'error');
            progressBar.classList.add('hidden');
        };

        xhr.send(formData);
    });

    function showMessage(message, type = 'success') {
        messageContainer.textContent = message;
        if (type === 'error') {
            messageContainer.className = 'text-red-500 font-medium p-2 rounded-md bg-red-50';
        } else {
            messageContainer.className = 'text-green-500 font-medium p-2 rounded-md bg-green-50';
        }
    }

    async function loadFiles() {
        try {
            const response = await fetch('api/get-files.php');
            if (!response.ok) throw new Error('No se pudo cargar la lista de archivos.');
            const data = await response.json();
            fileListBody.innerHTML = '';
            if (data.files.length === 0) {
                fileListBody.innerHTML = '<tr><td colspan="3" class="py-4 text-gray-500 text-center">Aún no has subido archivos.</td></tr>';
            } else {
                data.files.forEach(file => {
                    fileListBody.innerHTML += `
                        <tr class="border-b hover:bg-gray-50">
                            <td class="py-2 px-1">${escapeHTML(file.nombre_original)}</td>
                            <td class="py-2 px-1">${formatBytes(file.tamano_bytes)}</td>
                            <td class="py-2 px-1">${new Date(file.fecha_subida).toLocaleDateString()}</td>
                        </tr>
                    `;
                });
            }

            const usageMB = (data.quota.currentUsage / (1024*1024)).toFixed(2);
            const assignedMB = (data.quota.assignedQuota / (1024*1024)).toFixed(2);
            quotaText.textContent = `Usado: ${usageMB} MB / ${assignedMB} MB`;
        } catch (error) {
            fileListBody.innerHTML = `<tr><td colspan="3" class="py-4 text-red-500 text-center">${error.message}</td></tr>`;
        }
    }

    function formatBytes(bytes, decimals = 2) {
        if (bytes === 0) return '0 Bytes';
        const k = 1024;
        const dm = decimals < 0 ? 0 : decimals;
        const sizes = ['Bytes', 'KB', 'MB', 'GB', 'TB'];
        const i = Math.floor(Math.log(bytes) / Math.log(k));
        return parseFloat((bytes / Math.pow(k, i)).toFixed(dm)) + ' ' + sizes[i];
    }

    function escapeHTML(str) {
        return str.replace(/[&<>"']/g, function(m) {
            return {
                '&': '&amp;',
                '<': '&lt;',
                '>': '&gt;',
                '"': '&quot;',
                "'": '&#039;'
            }[m];
        });
    }

    loadFiles();
});