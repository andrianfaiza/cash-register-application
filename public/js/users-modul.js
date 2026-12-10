function showAccountModal(modalId, backdropId, boxId) {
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

function hideAccountModal(modalId, backdropId, boxId, callback) {
    const modal = document.getElementById(modalId);
    const backdrop = document.getElementById(backdropId);
    const box = document.getElementById(boxId);

    backdrop.classList.add('opacity-0');
    box.classList.add('opacity-0', 'scale-95');

    setTimeout(() => {
        modal.classList.add('hidden');
        document.body.classList.remove('overflow-hidden');
        if (callback) callback();
    }, 200);
}

function openAccountModal(resetForm = true) {
    if (resetForm) {
        document.getElementById('accountForm').reset();
    }
    showAccountModal('accountModal', 'accountModalBackdrop', 'accountModalBox');
}

function closeAccountModal() {
    hideAccountModal('accountModal', 'accountModalBackdrop', 'accountModalBox');
}

function openAccountPasswordModal(data, isReset) {
    const labels = window.accountModalLabels;
    document.getElementById('accountPasswordTitle').textContent = isReset ? labels.resetTitle : labels.createdTitle;
    document.getElementById('accountPasswordDescription').textContent = isReset ? labels.resetDescription : labels.createdDescription;
    document.getElementById('accountPasswordName').textContent = data.name;
    document.getElementById('accountPasswordEmail').textContent = data.email;
    document.getElementById('accountPasswordValue').value = data.password;
    showAccountModal('accountPasswordModal', 'accountPasswordBackdrop', 'accountPasswordBox');
}

function closeAccountPasswordModal() {
    hideAccountModal('accountPasswordModal', 'accountPasswordBackdrop', 'accountPasswordBox');
}

function copyAccountPassword() {
    const input = document.getElementById('accountPasswordValue');
    const button = document.getElementById('copyAccountPassword');
    const copyText = () => {
        input.select();
        input.setSelectionRange(0, input.value.length);
        document.execCommand('copy');
        button.textContent = button.dataset.copiedLabel;
        setTimeout(() => {
            button.textContent = button.dataset.copyLabel;
        }, 1600);
    };

    if (navigator.clipboard && window.isSecureContext) {
        navigator.clipboard.writeText(input.value).then(() => {
            button.textContent = button.dataset.copiedLabel;
            setTimeout(() => {
                button.textContent = button.dataset.copyLabel;
            }, 1600);
        }).catch(copyText);
    } else {
        copyText();
    }
}

function openAccountConfirm(type, id, name) {
    const labels = window.accountModalLabels;
    const isReset = type === 'reset';
    const form = document.getElementById('accountConfirmForm');
    const method = form.querySelector('[name="_method"]');

    document.getElementById('accountConfirmTitle').textContent = isReset ? labels.resetConfirmTitle : labels.deleteConfirmTitle;
    document.getElementById('accountConfirmMessage').textContent = (isReset ? labels.resetConfirmMessage : labels.deleteConfirmMessage).replace(':name', name);
    form.action = `${window.accountRoutes.base}/${id}${isReset ? '/password' : ''}`;
    method.value = isReset ? 'PATCH' : 'DELETE';
    document.getElementById('accountConfirmSubmit').className = `text-white text-sm font-semibold px-5 py-2 rounded-lg ${isReset ? 'bg-blue-600 hover:bg-blue-500' : 'bg-red-600 hover:bg-red-500'}`;

    showAccountModal('accountConfirmModal', 'accountConfirmBackdrop', 'accountConfirmBox');
}

function closeAccountConfirm() {
    hideAccountModal('accountConfirmModal', 'accountConfirmBackdrop', 'accountConfirmBox');
}

document.addEventListener('DOMContentLoaded', () => {
    if (window.accountPasswordResult) {
        const isReset = window.accountPasswordResultType === 'reset';
        openAccountPasswordModal(window.accountPasswordResult, isReset);
    } else if (window.accountOpenCreateModal) {
        openAccountModal(false);
    }
});

document.addEventListener('keydown', (event) => {
    if (event.key !== 'Escape') return;

    if (!document.getElementById('accountConfirmModal').classList.contains('hidden')) {
        closeAccountConfirm();
    } else if (!document.getElementById('accountPasswordModal').classList.contains('hidden')) {
        closeAccountPasswordModal();
    } else if (!document.getElementById('accountModal').classList.contains('hidden')) {
        closeAccountModal();
    }
});
