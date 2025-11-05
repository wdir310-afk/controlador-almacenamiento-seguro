document.addEventListener('DOMContentLoaded', () => {
    const settingsForm = document.getElementById('settings-form');
    const usersTableBody = document.getElementById('user-list');
    const groupsTableBody = document.getElementById('group-list');
    const addGroupForm = document.getElementById('add-group-form');
    const globalQuotaInput = document.getElementById('global_quota_mb');
    const bannedExtensionsInput = document.getElementById('banned_extensions');
    const notification = document.getElementById('global-status-message');

    const showNotification = (message, type = 'success') => {
        notification.textContent = message;
        notification.className = `p-3 rounded-lg ${type === 'success' ? 'bg-green-100 text-green-700' : 'bg-red-100 text-red-700'}`;
        notification.classList.remove('hidden');
        setTimeout(() => notification.classList.add('hidden'), 3000);
    };

    const loadAllData = () => {
        loadSettings();
        loadGroups();
        loadUsers();
    };

    const loadSettings = async () => {
        try {
            const res = await fetch('api/admin-api.php?action=get-settings');
            const data = await res.json();
            if (data.success) {
                globalQuotaInput.value = data.settings.global_quota_mb;
                bannedExtensionsInput.value = data.settings.banned_file_types;
            }
        } catch (err) {
            showNotification('Error al cargar configuración.', 'error');
        }
    };

    const loadGroups = async () => {
        try {
            const res = await fetch('api/admin-api.php?action=get-groups');
            const data = await res.json();
            if (data.success) {
                groupsTableBody.innerHTML = '';
                data.groups.forEach(group => {
                    groupsTableBody.innerHTML += `
                        <li class="flex justify-between items-center p-2 border-b">
                            <span>
                                ${group.name} 
                                <small>(${group.quota_mb || 'Global'} MB)</small>
                            </span>
                            <button data-id="${group.id}" class="delete-group-btn text-red-500 hover:underline">Eliminar</button>
                        </li>
                    `;
                });
            }
        } catch (err) {
            showNotification('Error al cargar grupos.', 'error');
        }
    };

    const loadUsers = async () => {
        try {
            const [usersRes, groupsRes] = await Promise.all([
                fetch('api/admin-api.php?action=get-users'),
                fetch('api/admin-api.php?action=get-groups')
            ]);

            const usersData = await usersRes.json();
            const groupsData = await groupsRes.json();

            if (usersData.success && groupsData.success) {
                usersTableBody.innerHTML = '';
                let groupOptions = '<option value="">Sin Grupo</option>';
                groupsData.groups.forEach(g => {
                    groupOptions += `<option value="${g.id}">${g.name}</option>`;
                });

                usersData.users.forEach(user => {
                    usersTableBody.innerHTML += `
                        <tr class="border-b" data-user-id="${user.id}">
                            <td class="p-2">${user.username} (${user.role})</td>
                            <td class="p-2">
                                <select class="user-group-select bg-gray-50 border border-gray-300 text-gray-900 text-sm rounded-lg p-2">
                                    ${groupOptions}
                                </select>
                            </td>
                            <td class="p-2">
                                <input type="number" class="user-quota-input w-24 bg-gray-50 border border-gray-300 text-gray-900 text-sm rounded-lg p-2" value="${user.quota_mb || ''}" placeholder="Global">
                                <span>MB</span>
                            </td>
                            <td class="p-2">
                                <button class="save-user-btn bg-blue-500 text-white px-3 py-1 rounded-lg hover:bg-blue-600">Guardar</button>
                            </td>
                        </tr>
                    `;
                    const userRow = usersTableBody.querySelector(`tr[data-user-id="${user.id}"]`);
                    if (user.group_id) {
                        userRow.querySelector('.user-group-select').value = user.group_id;
                    }
                });
            }
        } catch (err) {
            showNotification('Error al cargar usuarios.', 'error');
        }
    };

    settingsForm.addEventListener('submit', async (e) => {
        e.preventDefault();
        const formData = new FormData(settingsForm);
        formData.append('action', 'update-settings');

        try {
            const res = await fetch('api/admin-api.php', { method: 'POST', body: formData });
            const data = await res.json();
            if (data.success) {
                showNotification('Configuración guardada.');
            } else {
                showNotification(data.message, 'error');
            }
        } catch (err) {
            showNotification('Error al guardar.', 'error');
        }
    });

    addGroupForm.addEventListener('submit', async (e) => {
        e.preventDefault();
        const formData = new FormData(addGroupForm);
        formData.append('action', 'add-group');

        try {
            const res = await fetch('api/admin-api.php', { method: 'POST', body: formData });
            const data = await res.json();
            if (data.success) {
                showNotification('Grupo añadido.');
                addGroupForm.reset();
                loadAllData();
            } else {
                showNotification(data.message, 'error');
            }
        } catch (err) {
            showNotification('Error al añadir grupo.', 'error');
        }
    });

    document.body.addEventListener('click', async (e) => {
        if (e.target.classList.contains('save-user-btn')) {
            const row = e.target.closest('tr');
            const userId = row.dataset.userId;
            const groupId = row.querySelector('.user-group-select').value;
            const quotaMb = row.querySelector('.user-quota-input').value;

            const formData = new FormData();
            formData.append('action', 'update-user');
            formData.append('user_id', userId);
            formData.append('group_id', groupId);
            formData.append('quota_mb', quotaMb);

            try {
                const res = await fetch('api/admin-api.php', { method: 'POST', body: formData });
                const data = await res.json();
                if (data.success) {
                    showNotification('Usuario actualizado.');
                } else {
                    showNotification(data.message, 'error');
                }
            } catch (err) {
                showNotification('Error al guardar usuario.', 'error');
            }
        }

        if (e.target.classList.contains('delete-group-btn')) {
            const groupId = e.target.dataset.id;
            if (confirm('¿Seguro que quieres eliminar este grupo? Los usuarios asignados pasarán a "Sin Grupo".')) {
                const formData = new FormData();
                formData.append('action', 'delete-group');
                formData.append('group_id', groupId);

                try {
                    const res = await fetch('api/admin-api.php', { method: 'POST', body: formData });
                    const data = await res.json();
                    if (data.success) {
                        showNotification('Grupo eliminado.');
                        loadAllData();
                    } else {
                        showNotification(data.message, 'error');
                    }
                } catch (err) {
                    showNotification('Error al eliminar grupo.', 'error');
                }
            }
        }
    });

    loadAllData();
});