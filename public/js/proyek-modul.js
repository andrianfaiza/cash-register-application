let projectDeleteMode = false;
let projectById = {};

function initializeProjectData() {
    const dataElement = document.getElementById('proyekData');
    if (!dataElement) return;

    projectById = {};
    JSON.parse(dataElement.textContent).forEach((project) => {
        projectById[project.id] = project;
    });
}

function showProjectModal(modalId, backdropId, boxId) {
    const modal = document.getElementById(modalId);
    const backdrop = document.getElementById(backdropId);
    const box = document.getElementById(boxId);

    modal.classList.remove('hidden');
    requestAnimationFrame(() => {
        backdrop.classList.remove('opacity-0');
        box.classList.remove('opacity-0', 'scale-95');
    });
    document.body.classList.add('overflow-hidden');
}

function hideProjectModal(modalId, backdropId, boxId, afterClose) {
    const modal = document.getElementById(modalId);
    const backdrop = document.getElementById(backdropId);
    const box = document.getElementById(boxId);

    backdrop.classList.add('opacity-0');
    box.classList.add('opacity-0', 'scale-95');

    setTimeout(() => {
        modal.classList.add('hidden');
        document.body.classList.remove('overflow-hidden');
        if (afterClose) {
            afterClose();
        }
    }, 200);
}

function createDepartmentTag(departmentName) {
    const tag = document.createElement('span');
    tag.className = 'flex items-center gap-1 bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-200 text-xs font-medium px-3 py-1.5 rounded-full';

    tag.appendChild(document.createTextNode(departmentName));

    const input = document.createElement('input');
    input.type = 'hidden';
    input.name = 'departemen[]';
    input.value = departmentName;
    tag.appendChild(input);

    const removeButton = document.createElement('button');
    removeButton.type = 'button';
    removeButton.className = 'text-slate-400 hover:text-slate-600 dark:hover:text-slate-200';
    removeButton.innerHTML = '&times;';
    removeButton.addEventListener('click', () => tag.remove());
    tag.appendChild(removeButton);

    return tag;
}

function resetDepartmentTags(departments = ['Logistik', 'Operasional']) {
    const departmentTags = document.getElementById('departemenTags');
    const addDepartmentButton = departmentTags.querySelector('button[onclick="addDepartemen()"]');
    departmentTags.querySelectorAll('span').forEach((span) => span.remove());
    departments.forEach((departmentName) => {
        departmentTags.insertBefore(createDepartmentTag(departmentName), addDepartmentButton);
    });
}

function resetProyekForm() {
    const form = document.getElementById('proyekForm');
    if (!form) return;

    form.action = window.proyekRoutes.store;
    form.querySelector('[name="_method"]')?.remove();
    form.reset();

    const modalTitle = document.getElementById('proyekModalTitle');
    if (modalTitle) {
        modalTitle.textContent = modalTitle.dataset.titleAdd || 'Tambah Proyek Baru';
    }

    resetDepartmentTags();
    const leadSelect = document.getElementById('projectLeadSelect');
    leadSelect.classList.add('hidden');
    leadSelect.value = '';
}

function openProyekModal(resetForm = true) {
    if (resetForm) {
        resetProyekForm();
    }

    showProjectModal('proyekModal', 'proyekModalBackdrop', 'proyekModalBox');
}

function closeProyekModal() {
    hideProjectModal('proyekModal', 'proyekModalBackdrop', 'proyekModalBox', resetProyekForm);
}

function editProyek(id) {
    const project = projectById[id];
    if (!project) return;

    const form = document.getElementById('proyekForm');
    form.action = `${window.proyekRoutes.update}/${id}`;

    const modalTitle = document.getElementById('proyekModalTitle');
    if (modalTitle) {
        modalTitle.textContent = modalTitle.dataset.titleEdit || 'Edit Proyek';
    }

    let methodInput = form.querySelector('[name="_method"]');
    if (!methodInput) {
        methodInput = document.createElement('input');
        methodInput.type = 'hidden';
        methodInput.name = '_method';
        form.prepend(methodInput);
    }
    methodInput.value = 'PUT';

    form.querySelector('[name="nama_proyek"]').value = project.nama_proyek;
    form.querySelector('[name="kategori_proyek"]').value = project.kategori_proyek;
    form.querySelector('[name="deskripsi"]').value = project.deskripsi ?? '';
    form.querySelector('[name="pagu_anggaran"]').value = project.pagu_anggaran;
    form.querySelector('[name="tanggal_mulai"]').value = project.tanggal_mulai ?? '';
    form.querySelector('[name="tanggal_selesai"]').value = project.tanggal_selesai ?? '';

    const leadSelect = document.getElementById('projectLeadSelect');
    if (project.project_lead_id) {
        leadSelect.classList.remove('hidden');
        leadSelect.value = project.project_lead_id;
    } else {
        leadSelect.classList.add('hidden');
        leadSelect.value = '';
    }

    resetDepartmentTags(project.departemen?.length ? project.departemen : []);

    showProjectModal('proyekModal', 'proyekModalBackdrop', 'proyekModalBox');
}

function projectCategoryLabel(category, isEnglish) {
    const labels = {
        infrastruktur: isEnglish ? 'Infrastructure' : 'Infrastruktur',
        teknologi: isEnglish ? 'Technology & Systems' : 'Teknologi & Sistem',
        renovasi: isEnglish ? 'Renovation' : 'Renovasi',
        k3: isEnglish ? 'Health & Environment' : 'K3 & Lingkungan',
    };

    return labels[category] || category || (isEnglish ? 'Not specified' : 'Tidak ditentukan');
}

function renderProjectTransactions(transactions, isEnglish) {
    const container = document.getElementById('proyekDetailTransactions');
    container.replaceChildren();

    if (transactions.length === 0) {
        const emptyState = document.createElement('p');
        emptyState.className = 'text-sm text-slate-400 text-center py-4';
        emptyState.textContent = isEnglish ? 'No related transactions.' : 'Belum ada transaksi terkait.';
        container.appendChild(emptyState);
        return;
    }

    const statusLabels = {
        Sukses: isEnglish ? 'Success' : 'Sukses',
        Pending: 'Pending',
        Gagal: isEnglish ? 'Failed' : 'Gagal',
    };
    const statusClasses = {
        Sukses: 'bg-emerald-100 text-emerald-700 dark:bg-emerald-950 dark:text-emerald-400',
        Pending: 'bg-amber-100 text-amber-700 dark:bg-amber-950 dark:text-amber-400',
        Gagal: 'bg-red-100 text-red-700 dark:bg-red-950 dark:text-red-400',
    };

    transactions.forEach((transaction) => {
        const isIncome = transaction.tipe === 'masuk';
        const row = document.createElement('div');
        row.className = 'flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 rounded-xl border border-slate-100 dark:border-slate-800 bg-slate-50 dark:bg-slate-950/40 px-3 py-2.5';

        const description = document.createElement('div');
        description.className = 'flex min-w-0 items-start gap-2';

        const sign = document.createElement('span');
        sign.className = `shrink-0 font-bold ${isIncome ? 'text-emerald-600 dark:text-emerald-400' : 'text-red-500 dark:text-red-400'}`;
        sign.textContent = isIncome ? '+' : '-';
        description.appendChild(sign);

        const transactionInfo = document.createElement('div');
        transactionInfo.className = 'min-w-0';

        const category = document.createElement('p');
        category.className = 'text-sm font-medium text-slate-800 dark:text-slate-200 break-words';
        category.textContent = transaction.kategori || (isEnglish ? 'Uncategorized' : 'Tanpa kategori');

        const date = document.createElement('p');
        date.className = 'text-xs text-slate-400 dark:text-slate-500';
        date.textContent = transaction.tanggal_display;

        transactionInfo.append(category, date);
        description.appendChild(transactionInfo);

        const amountAndStatus = document.createElement('div');
        amountAndStatus.className = 'flex items-center justify-between sm:justify-end gap-2 sm:shrink-0';

        const amount = document.createElement('span');
        amount.className = `text-sm font-semibold whitespace-nowrap ${isIncome ? 'text-emerald-600 dark:text-emerald-400' : 'text-red-500 dark:text-red-400'}`;
        amount.textContent = transaction.nominal_display;

        const status = document.createElement('span');
        status.className = `inline-block rounded-full px-2 py-0.5 text-[10px] font-semibold whitespace-nowrap ${statusClasses[transaction.status] || 'bg-slate-100 text-slate-600 dark:bg-slate-800 dark:text-slate-300'}`;
        status.textContent = statusLabels[transaction.status] || transaction.status;

        amountAndStatus.append(amount, status);
        row.append(description, amountAndStatus);
        container.appendChild(row);
    });
}

function openProyekDetail(id) {
    const project = projectById[id];
    if (!project) return;

    const isEnglish = ((window.__APP_SETTINGS__ || {}).bahasa || 'id') === 'en';
    const fallback = isEnglish ? 'Not specified' : 'Tidak ditentukan';
    const progress = Math.max(0, Math.min(100, Number(project.progress) || 0));
    const rawProgress = Number(project.raw_progress) || 0;
    const overBudgetLabel = isEnglish ? 'Over budget' : 'Melebihi pagu';
    const schedule = [project.tanggal_mulai_display, project.tanggal_selesai_display]
        .filter(Boolean)
        .join(' - ');

    document.getElementById('proyekDetailName').textContent = project.nama_proyek;
    document.getElementById('proyekDetailCategory').textContent = projectCategoryLabel(project.kategori_proyek, isEnglish);
    document.getElementById('proyekDetailSchedule').textContent = schedule || fallback;
    document.getElementById('proyekDetailLead').textContent = project.project_lead || fallback;
    document.getElementById('proyekDetailDepartments').textContent = project.departemen.length
        ? project.departemen.join(', ')
        : fallback;
    document.getElementById('proyekDetailDescription').textContent = project.deskripsi
        || (isEnglish ? 'No description.' : 'Tidak ada deskripsi.');
    document.getElementById('proyekDetailBudget').textContent = project.budget_display;
    document.getElementById('proyekDetailSpent').textContent = project.spent_display;
    document.getElementById('proyekDetailRemaining').textContent = project.remaining_budget_display;
    document.getElementById('proyekDetailProgressLabel').textContent = project.is_over_budget
        ? `${rawProgress}% (${overBudgetLabel})`
        : `${rawProgress}%`;
    document.getElementById('proyekDetailProgressBar').style.width = `${progress}%`;
    renderProjectTransactions(project.transactions, isEnglish);

    showProjectModal('proyekDetailModal', 'proyekDetailModalBackdrop', 'proyekDetailModalBox');
}

function closeProyekDetail() {
    hideProjectModal('proyekDetailModal', 'proyekDetailModalBackdrop', 'proyekDetailModalBox');
}

function toggleHapusMode() {
    if (projectDeleteMode) {
        const selectedProjectCheckboxes = document.querySelectorAll('.proyek-checkbox:checked');
        if (selectedProjectCheckboxes.length === 0) {
            exitProjectDeleteMode();
            return;
        }
        const deleteButton = document.getElementById('btnHapusProyek');
        const confirmTemplate = deleteButton?.dataset.confirmDelete || 'Hapus :count proyek terpilih?';
        const confirmationMessage = confirmTemplate.replace(':count', selectedProjectCheckboxes.length);

        if (!confirm(confirmationMessage)) return;

        const deleteProjectIds = document.getElementById('deleteProyekIds');
        deleteProjectIds.innerHTML = '';
        selectedProjectCheckboxes.forEach((checkbox) => {
            const input = document.createElement('input');
            input.type = 'hidden';
            input.name = 'ids[]';
            input.value = checkbox.value;
            deleteProjectIds.appendChild(input);
        });
        document.getElementById('deleteProyekForm').submit();
        return;
    }

    projectDeleteMode = true;
    document.querySelectorAll('.hapus-col').forEach((column) => column.classList.remove('hidden'));
    const deleteButton = document.getElementById('btnHapusProyek');
    const labelDeleteSelected = deleteButton.dataset.labelDeleteSelected || 'Hapus Terpilih';
    renderProjectDeleteButton(deleteButton, labelDeleteSelected);
}

function renderProjectDeleteButton(button, label) {
    button.innerHTML = `
        <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
            <path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
        </svg>
        ${label}`;
}

function exitProjectDeleteMode() {
    projectDeleteMode = false;
    document.querySelectorAll('.hapus-col').forEach((column) => column.classList.add('hidden'));
    document.querySelectorAll('.proyek-checkbox').forEach((checkbox) => { checkbox.checked = false; });
    const deleteButton = document.getElementById('btnHapusProyek');
    const deleteLabel = deleteButton.dataset.labelDelete || 'Hapus';
    renderProjectDeleteButton(deleteButton, deleteLabel);
}

document.addEventListener('keydown', (event) => {
    if (event.key === 'Escape') {
        if (projectDeleteMode) {
            exitProjectDeleteMode();
            return;
        }
        const detailModal = document.getElementById('proyekDetailModal');
        if (detailModal && !detailModal.classList.contains('hidden')) {
            closeProyekDetail();
            return;
        }
        if (!document.getElementById('proyekModal').classList.contains('hidden')) {
            closeProyekModal();
        }
    }
});

function addDepartemen() {
    const isEnglish = ((window.__APP_SETTINGS__ || {}).bahasa || 'id') === 'en';
    const departmentInput = prompt(isEnglish ? 'Department name:' : 'Nama departemen:');
    const departmentName = (departmentInput || '').trim();
    if (!departmentName) return;

    const departmentTags = document.getElementById('departemenTags');
    const addDepartmentButton = departmentTags.querySelector('button[onclick="addDepartemen()"]');
    departmentTags.insertBefore(createDepartmentTag(departmentName), addDepartmentButton);
}

function handleProyekSubmit() {
    return true;
}

function initializeProyekModule() {
    initializeProjectData();

    const form = document.getElementById('proyekForm');
    if (form?.dataset.openOnErrors === 'true') {
        openProyekModal(false);
    }
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initializeProyekModule, { once: true });
} else {
    initializeProyekModule();
}

document.addEventListener('livewire:navigated', initializeProyekModule);
document.addEventListener('turbo:load', initializeProyekModule);
