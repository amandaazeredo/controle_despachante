const form           = document.getElementById('loginForm');
const btnLogar       = form.querySelector('.btn-logar');

const linkEsqueci    = document.getElementById('esqueciSenha');
const modal          = document.getElementById('modalRecuperacao');
const formRecup      = document.getElementById('formRecuperacao');
const msgRecup       = document.getElementById('msgRecuperacao');
const btnFecharModal = document.getElementById('btnFecharModal');

// ---------- LOGIN ----------
form.addEventListener('submit', async (e) => {
  e.preventDefault();

  const usuario = document.getElementById('usuario').value.trim();
  const senha   = document.getElementById('senha').value;

  if (!usuario || !senha) {
    alert('Por favor, preencha todos os campos.');
    return;
  }

  btnLogar.disabled    = true;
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
      btnLogar.disabled    = false;
      btnLogar.textContent = 'Logar';
      return;
    }

    window.location.href = 'painel.php';
  } catch (err) {
    console.error(err);
    alert('Erro de conexão com o servidor.');
    btnLogar.disabled    = false;
    btnLogar.textContent = 'Logar';
  }
});

// ----------  RECUPERAÇÃO ----------
linkEsqueci.addEventListener('click', (e) => {
  e.preventDefault();
  modal.style.display = 'flex';
  msgRecup.textContent = '';
  formRecup.reset();
});

btnFecharModal.addEventListener('click', () => {
  modal.style.display = 'none';
});

modal.addEventListener('click', (e) => {
  if (e.target === modal) modal.style.display = 'none';
});

// ---------- ENVIO DO E-MAIL DE RECUPERAÇÃO ----------
formRecup.addEventListener('submit', async (e) => {
  e.preventDefault();

  const email = document.getElementById('emailRecuperacao').value.trim();
  if (!email) return;

  const btn = formRecup.querySelector('button[type="submit"]');
  btn.disabled    = true;
  btn.textContent = 'Enviando...';
  msgRecup.textContent = '';

  try {
    const fd = new FormData();
    fd.append('email', email);

    const resp = await fetch('api/solicitar_recuperacao.php', {
      method: 'POST',
      body: fd,
      credentials: 'same-origin',
    });
    const data = await resp.json();

    msgRecup.style.color = data.ok ? '#4ade80' : '#f87171';
    msgRecup.textContent = data.msg || (data.ok ? 'Verifique seu e-mail.' : 'Erro ao processar.');
  } catch (err) {
    msgRecup.style.color = '#f87171';
    msgRecup.textContent = 'Erro de conexão. Tente novamente.';
  } finally {
    btn.disabled    = false;
    btn.textContent = 'Enviar';
  }
});