// Confirma a sessão no servidor (defesa em profundidade)
fetch('api/sessao.php', { credentials: 'same-origin' })
  .then(r => r.json())
  .then(d => {
    if (!d.logado) {
      window.location.href = 'index.html';
      return;
    }
    const span = document.getElementById('usuarioLogado');
    if (span && d.nome) span.textContent = d.nome;
  })
  .catch(() => { window.location.href = 'index.html'; });

// Alternância de páginas
const menuItens = document.querySelectorAll('.menu-item');
const paginas   = document.querySelectorAll('.page');
const titulo    = document.getElementById('tituloPagina');

const titulos = {
  home: 'Painel',
  clientes: 'Cadastro de Clientes',
  ordens: 'Ordens de Serviço',
  servicos: 'Cadastro de Serviços',
  financeiro: 'Controle Financeiro',
  agenda: 'Agenda e Prazos',
  pesquisa: 'Pesquisa e Filtros',
  relatorios: 'Relatórios'
};

menuItens.forEach(item => {
  item.addEventListener('click', () => {
    const page = item.dataset.page;
    menuItens.forEach(i => i.classList.remove('active'));
    item.classList.add('active');
    paginas.forEach(p => p.classList.remove('active'));
    document.getElementById('page-' + page).classList.add('active');
    titulo.textContent = titulos[page] || 'Painel';
  });
});

// Logout real no servidor
document.getElementById('btnSair').addEventListener('click', async () => {
  try {
    await fetch('api/logout.php', { credentials: 'same-origin' });
  } catch (_) {}
  window.location.href = 'index.html';
});
/* =========================================================
   MÓDULO CLIENTES — CRUD
   ========================================================= */

const tbodyClientes   = document.getElementById('tbodyClientes');
const buscaCliente    = document.getElementById('buscaCliente');
const btnNovoCliente  = document.getElementById('btnNovoCliente');
const modalCliente    = document.getElementById('modalCliente');
const formCliente     = document.getElementById('formCliente');
const tituloModalCli  = document.getElementById('tituloModalCliente');
const clienteId       = document.getElementById('clienteId');
const clienteNome     = document.getElementById('clienteNome');
const clienteTelefone = document.getElementById('clienteTelefone');
const clienteEmail    = document.getElementById('clienteEmail');
const clienteObs      = document.getElementById('clienteObservacoes');
const clienteAtivo    = document.getElementById('clienteAtivo');
const wrapAtivo       = document.getElementById('wrapAtivo');
const msgCliente      = document.getElementById('msgCliente');
const btnSalvarCli    = document.getElementById('btnSalvarCliente');
const btnCancelarCli  = document.getElementById('btnCancelarCliente');

let clientesCache = [];

/* -------- Helpers -------- */
function escapeHtml(s) {
  if (s === null || s === undefined) return '';
  return String(s)
    .replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;')
    .replace(/"/g, '&quot;').replace(/'/g, '&#39;');
}

function abrirModalCliente(modo, dados) {
  msgCliente.textContent = '';
  formCliente.reset();
  clienteId.value = '';

  if (modo === 'editar' && dados) {
    tituloModalCli.textContent = 'Editar Cliente';
    clienteId.value       = dados.id_cliente;
    clienteNome.value     = dados.nome || '';
    clienteTelefone.value = dados.telefone || '';
    clienteEmail.value    = dados.email || '';
    clienteObs.value      = dados.observacoes || '';
    clienteAtivo.value    = String(dados.ativo);
    wrapAtivo.style.display = 'flex';
  } else {
    tituloModalCli.textContent = 'Novo Cliente';
    wrapAtivo.style.display = 'none';
  }
  modalCliente.style.display = 'flex';
  setTimeout(() => clienteNome.focus(), 50);
}

function fecharModalCliente() {
  modalCliente.style.display = 'none';
}

/* -------- Renderização -------- */
function renderClientes(lista) {
  if (!Array.isArray(lista) || lista.length === 0) {
    tbodyClientes.innerHTML = '<tr><td colspan="5" class="tabela-vazia">Nenhum cliente encontrado.</td></tr>';
    return;
  }

  tbodyClientes.innerHTML = lista.map(c => {
    const tel   = c.telefone ? escapeHtml(c.telefone) : '—';
    const email = c.email    ? escapeHtml(c.email)    : '—';
    const ativo = Number(c.ativo) === 1;
    return `
      <tr>
        <td data-label="Nome">${escapeHtml(c.nome)}</td>
        <td data-label="Telefone">${tel}</td>
        <td data-label="E-mail">${email}</td>
        <td data-label="Status">
          <span class="badge ${ativo ? 'badge-ativo' : 'badge-inativo'}">
            ${ativo ? 'Ativo' : 'Inativo'}
          </span>
        </td>
        <td data-label="Ações" class="acoes-celula">
          <button type="button" class="btn-acao editar"  data-id="${c.id_cliente}">Editar</button>
          <button type="button" class="btn-acao excluir" data-id="${c.id_cliente}" data-nome="${escapeHtml(c.nome)}">Excluir</button>
        </td>
      </tr>`;
  }).join('');
}

/* -------- Carregar lista -------- */
async function carregarClientes() {
  try {
    const q = buscaCliente.value.trim();
    const url = 'api/clientes_listar.php' + (q ? '?q=' + encodeURIComponent(q) : '');
    const resp = await fetch(url, { credentials: 'same-origin' });
    const data = await resp.json();

    if (!resp.ok || !data.ok) {
      tbodyClientes.innerHTML = `<tr><td colspan="5" class="tabela-vazia">${escapeHtml(data.msg || 'Erro ao carregar.')}</td></tr>`;
      return;
    }
    clientesCache = data.clientes;
    renderClientes(clientesCache);
  } catch (err) {
    console.error(err);
    tbodyClientes.innerHTML = '<tr><td colspan="5" class="tabela-vazia">Erro de conexão.</td></tr>';
  }
}

/* -------- Busca com debounce -------- */
let timerBusca;
buscaCliente.addEventListener('input', () => {
  clearTimeout(timerBusca);
  timerBusca = setTimeout(carregarClientes, 350);
});

/* -------- Novo -------- */
btnNovoCliente.addEventListener('click', () => abrirModalCliente('novo'));

/* -------- Cancelar / fechar -------- */
btnCancelarCli.addEventListener('click', fecharModalCliente);
modalCliente.addEventListener('click', (e) => {
  if (e.target === modalCliente) fecharModalCliente();
});

/* -------- Salvar (criar ou editar) -------- */
formCliente.addEventListener('submit', async (e) => {
  e.preventDefault();

  const id = clienteId.value;
  const editando = id !== '';

  if (!clienteNome.value.trim()) {
    msgCliente.style.color = '#f87171';
    msgCliente.textContent = 'Informe o nome/razão social.';
    return;
  }

  btnSalvarCli.disabled    = true;
  btnSalvarCli.textContent = 'Salvando...';
  msgCliente.textContent   = '';

  try {
    const fd = new FormData();
    fd.append('nome',        clienteNome.value.trim());
    fd.append('telefone',    clienteTelefone.value.trim());
    fd.append('email',       clienteEmail.value.trim());
    fd.append('observacoes', clienteObs.value.trim());
    if (editando) {
      fd.append('id_cliente', id);
      fd.append('ativo', clienteAtivo.value);
    }

    const url  = editando ? 'api/clientes_atualizar.php' : 'api/clientes_criar.php';
    const resp = await fetch(url, {
      method: 'POST',
      body: fd,
      credentials: 'same-origin',
    });
    const data = await resp.json();

    if (!resp.ok || !data.ok) {
      msgCliente.style.color = '#f87171';
      msgCliente.textContent = data.msg || 'Erro ao salvar.';
      return;
    }

    msgCliente.style.color = '#4ade80';
    msgCliente.textContent = data.msg;

    setTimeout(() => {
      fecharModalCliente();
      carregarClientes();
    }, 600);
  } catch (err) {
    console.error(err);
    msgCliente.style.color = '#f87171';
    msgCliente.textContent = 'Erro de conexão.';
  } finally {
    btnSalvarCli.disabled    = false;
    btnSalvarCli.textContent = 'Salvar';
  }
});

// Delegar cliques nas ações da tabela
tbodyClientes.addEventListener('click', async (e) => {
  const btn = e.target.closest('button.btn-acao');
  if (!btn) return;

  const id = parseInt(btn.dataset.id, 10);

  if (btn.classList.contains('editar')) {
    // Busca dados completos no servidor
    try {
      const resp = await fetch('api/clientes_obter.php?id=' + id, { credentials: 'same-origin' });
      const data = await resp.json();
      if (!resp.ok || !data.ok) {
        alert(data.msg || 'Cliente não encontrado.');
        return;
      }
      abrirModalCliente('editar', data.cliente);
    } catch {
      alert('Erro de conexão.');
    }
  }

  if (btn.classList.contains('excluir')) {
    const nome = btn.dataset.nome || 'este cliente';
    if (!confirm(`Deseja realmente excluir "${nome}"?\n\nEsta ação não pode ser desfeita.`)) return;

    try {
      const fd = new FormData();
      fd.append('id_cliente', id);
      const resp = await fetch('api/clientes_excluir.php', {
        method: 'POST',
        body: fd,
        credentials: 'same-origin',
      });
      const data = await resp.json();
      if (!resp.ok || !data.ok) {
        alert(data.msg || 'Erro ao excluir.');
        return;
      }
      carregarClientes();
    } catch {
      alert('Erro de conexão.');
    }
  }
});

// Carrega ao abrir a página "clientes" 
const menuClientes = document.querySelector('.menu-item[data-page="clientes"]');
if (menuClientes) {
  menuClientes.addEventListener('click', () => {
    if (clientesCache.length === 0) carregarClientes();
  });
}

// Carga inicial caso a página já abra em clientes (não é o caso padrão, mas garante)
carregarClientes();