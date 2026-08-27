$('#formEditarPerfil').on('submit', function (e) {
	e.preventDefault();
	const formData = new FormData(this);

	$.ajax({
		url: BASE_URL + '/app/sse/update-profile.php',
		method: 'POST',
		data: formData,
		processData: false,
		contentType: false,
		success: function (res) {
			if (typeof res === 'string') {
				try {
					res = JSON.parse(res);
				} catch (_) { }
			}

			if (res && res.success) {
				const $avatar = $('#userDropdown img.avatar');
				const $name = $('#userDropdown span');

				// 🔥 Prefixa PUBLIC_URL ao caminho relativo vindo do backend
				if ($avatar && res.avatar_url) {
					$avatar.attr('src', PUBLIC_URL + res.avatar_url);
				}
				if ($name && res.username) {
					$name.text(res.username);
				}

				alert('Perfil atualizado com sucesso!');
			} else {
				alert('Erro ao atualizar perfil.');
			}
		},
		error: function () {
			alert('Erro ao atualizar perfil.');
		}
	});
});