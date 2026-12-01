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
        <div class="page" id="page-clientes"><p class="placeholder">Módulo de Clientes em construção.</p></div>
        <div class="page" id="page-ordens"><p class="placeholder">Módulo de Ordens de Serviço em construção.</p></div>
        <div class="page" id="page-servicos"><p class="placeholder">Módulo de Serviços em construção.</p></div>
      </section>
    </main>
  </div>
  <script src="painel.js"></script>
</body>
</html>