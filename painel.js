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