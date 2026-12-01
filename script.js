const form       = document.getElementById('loginForm');
const linkEsqueci= document.getElementById('esqueciSenha');
const btnLogar   = form.querySelector('.btn-logar');

form.addEventListener('submit', async (e) => {
  e.preventDefault();

  const usuario = document.getElementById('usuario').value.trim();
  const senha   = document.getElementById('senha').value;

  if (!usuario || !senha) {
    alert('Por favor, preencha todos os campos.');
    return;
  }

  btnLogar.disabled = true;
  btnLogar.textContent = 'Entrando...';

  try {
    const fd = new FormData();
    fd.append('usuario', usuario);
    fd.append('senha',   senha);

    const resp = await fetch('api/login.php', {
      method: 'POST',
      body: fd,
      credentials: 'same-origin',
    });
    const data = await resp.json();

    if (!resp.ok || !data.ok) {
      alert(data.msg || 'Não foi possível entrar.');
      btnLogar.disabled = false;
      btnLogar.textContent = 'Logar';
      return;
    }

    // Sessão criada no PHP — basta redirecionar
    window.location.href = 'painel.php';
  } catch (err) {
    console.error(err);
    alert('Erro de conexão com o servidor.');
    btnLogar.disabled = false;
    btnLogar.textContent = 'Logar';
  }
});

linkEsqueci.addEventListener('click', (e) => {
  e.preventDefault();
  alert('Funcionalidade de recuperação de senha em breve.');
});