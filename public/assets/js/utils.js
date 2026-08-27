// ===== UTILITÁRIOS =====
function showLoading(selector, html) {
	const node = document.querySelector(selector);
	if (node) {
		node.innerHTML = html;
		node.style.display = 'flex';
	}
}

// Função utilitária para toasts Bootstrap
function showToast(message, type = 'info') {
	const toastId = 'toast-' + Math.random().toString(36).substr(2, 9);
	const bgClass = {
		success: 'bg-success',
		error: 'bg-danger',
		info: 'bg-info',
		warning: 'bg-warning'
	}[type] || 'bg-secondary';

	const $toast = $(`
    <div id="${toastId}" class="toast align-items-center text-white ${bgClass} border-0" role="alert" aria-live="assertive" aria-atomic="true">
      <div class="toast-header ${bgClass}">
        <i class="fa fa-bell me-2"></i>
        <strong class="me-auto">Notificação</strong>
        <small class="text-muted">agora</small>
        <button type="button" class="btn-close" data-bs-dismiss="toast" aria-label="Close"></button>
      </div>
      <div class="toast-body ${bgClass}">
        ${message}
      </div>
    </div>
  `);

	$('#toastContainer').append($toast);
	new bootstrap.Toast($toast[0], {
		delay: 5000
	}).show();
}