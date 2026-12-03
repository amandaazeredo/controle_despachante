<?php
session_start();
if (empty($_SESSION['usuario_id'])) {
    header('Location: index.html');
    exit;
}
$nomeUsuario = htmlspecialchars($_SESSION['usuario_nome'], ENT_QUOTES, 'UTF-8');
$loginUsuario= htmlspecialchars($_SESSION['usuario_login'],ENT_QUOTES, 'UTF-8');
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Painel - Controle Despachante</title>
  <link rel="icon" type="image/png" href="Imagens/logo.png">
  <link rel="stylesheet" href="painel.css">
</head>
<!-- Modal de cadastro/edição de cliente -->
<div id="modalCliente" class="modal-overlay" style="display:none;">
  <div class="modal-box modal-box-lg">
    <h3 id="tituloModalCliente">Novo Cliente</h3>
    <form id="formCliente">
      <input type="hidden" id="clienteId" name="id_cliente" value="">
      <div class="input-group">
        <label for="clienteNome">Nome / Razão Social *</label>
        <input type="text" id="clienteNome" name="nome" maxlength="150" required>
      </div>
      <div class="input-group">
        <label for="clienteTelefone">Telefone</label>
        <input type="text" id="clienteTelefone" name="telefone" maxlength="20" placeholder="(11) 99999-9999">
      </div>
      <div class="input-group">
        <label for="clienteEmail">E-mail</label>
        <input type="email" id="clienteEmail" name="email" maxlength="150">
      </div>
      <div class="input-group">
        <label for="clienteObservacoes">Observações</label>
        <textarea id="clienteObservacoes" name="observacoes" rows="4"></textarea>
      </div>
      <div class="input-group" id="wrapAtivo" style="display:none;">
        <label for="clienteAtivo">Status</label>
        <select id="clienteAtivo" name="ativo">
          <option value="1">Ativo</option>
          <option value="0">Inativo</option>
        </select>
      </div>
      <p id="msgCliente" class="msg-form"></p>
      <div class="modal-acoes">
        <button type="button" id="btnCancelarCliente" class="btn-sair">Cancelar</button>
        <button type="submit" class="btn-logar" id="btnSalvarCliente">Salvar</button>
      </div>
    </form>
  </div>
</div>
<body>
  <div class="app">
    <aside class="sidebar">
      <div class="sidebar-logo">
        <img src="Imagens/logo.png" alt="Logo">
      </div>
      <nav class="menu">
        <button class="menu-item active" data-page="home">Painel</button>
        <button class="menu-item" data-page="clientes">Cadastro de Clientes</button>
        <button class="menu-item" data-page="ordens">Ordens de Serviço</button>
        <button class="menu-item" data-page="servicos">Cadastro de Serviços</button>
        <button class="menu-item" data-page="financeiro">Controle Financeiro</button>
        <button class="menu-item" data-page="agenda">Agenda e Prazos</button>
        <button class="menu-item" data-page="pesquisa">Pesquisa e Filtros</button>
        <button class="menu-item" data-page="relatorios">Relatórios</button>
      </nav>
      <div class="sidebar-footer">
        <span id="usuarioLogado"><?= $nomeUsuario ?></span>
        <button id="btnSair" class="btn-sair">Sair</button>
      </div>
    </aside>

    <main class="content">
      <header class="topbar">
        <h1 id="tituloPagina">Painel</h1>
      </header>
      <section class="page-container">
        <div class="page active" id="page-home"><p class="placeholder">Painel principal em construção.</p></div>
<div class="page" id="page-clientes">
  <div class="clientes-toolbar">
    <input type="text" id="buscaCliente" class="input-busca" placeholder="Buscar por nome, telefone ou e-mail...">
    <button type="button" class="btn-novo" id="btnNovoCliente">+ Novo Cliente</button>
  </div>

  <div class="clientes-tabela-wrap">
    <table class="tabela-clientes">
      <thead>
        <tr>
          <th>Nome / Razão Social</th>
          <th>Telefone</th>
          <th>E-mail</th>
          <th style="width:110px;">Status</th>
          <th style="width:150px; text-align:right;">Ações</th>
        </tr>
      </thead>
      <tbody id="tbodyClientes">
        <tr><td colspan="5" class="tabela-vazia">Carregando...</td></tr>
      </tbody>
    </table>
  </div>
</div>        <div class="page" id="page-ordens"><p class="placeholder">Módulo de Ordens de Serviço em construção.</p></div>
        <div class="page" id="page-servicos"><p class="placeholder">Módulo de Serviços em construção.</p></div>
      </section>
    </main>
  </div>
  <script src="painel.js"></script>
</body>
</html>