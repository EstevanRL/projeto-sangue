<?php
$displayName = trim((string) ($currentUser['nome'] ?? ''));
$profile = (string) ($currentUser['perfil'] ?? 'aluno');
?>
<?php if ($isLoggedIn): ?>
<section class="hero">
    <h1>Que bom ter você por aqui<?= $displayName !== '' ? ', ' . htmlspecialchars($displayName, ENT_QUOTES, 'UTF-8') : '' ?>!</h1>
    <p>Você já está conectado à sua conta. Continue de onde parou, consulte combinações sanguíneas ou pratique seus conhecimentos de genética.</p>
    <div class="hero-actions">
        <a class="button" href="<?= htmlspecialchars(app_url('dashboard.php'), ENT_QUOTES, 'UTF-8') ?>">Ir para meu painel</a>
        <?php if ($profile === 'professor'): ?>
            <a class="button secondary" href="<?= htmlspecialchars(app_url('consulta.php'), ENT_QUOTES, 'UTF-8') ?>">Consultar tipos sanguíneos</a>
        <?php else: ?>
            <a class="button secondary" href="<?= htmlspecialchars(app_url('consulta.php'), ENT_QUOTES, 'UTF-8') ?>">Fazer minha consulta</a>
        <?php endif; ?>
        <a class="button quiz-home-button" href="<?= htmlspecialchars(app_url('quiz.php'), ENT_QUOTES, 'UTF-8') ?>">Jogar quiz de genética</a>
    </div>
</section>
<?php else: ?>
<section class="hero">
    <h1>Compatibilidade entre tipos sanguíneos</h1>
    <p>Cadastre seu tipo sanguíneo, consulte a compatibilidade com outra pessoa e veja quais tipos sanguíneos podem resultar da combinação dos dois.</p>
    <div class="hero-actions">
        <a class="button" href="<?= htmlspecialchars(app_url('auth/cadastro.php'), ENT_QUOTES, 'UTF-8') ?>">Criar cadastro</a>
        <a class="button secondary" href="<?= htmlspecialchars(app_url('auth/login.php'), ENT_QUOTES, 'UTF-8') ?>">Entrar</a>
        <a class="button quiz-home-button" href="<?= htmlspecialchars(app_url('quiz.php'), ENT_QUOTES, 'UTF-8') ?>">Jogar quiz de genética</a>
    </div>
</section>
<?php endif; ?>
<div class="grid">
    <section class="card"><h2>Compatibilidade</h2><p class="muted">Compare dois tipos sanguíneos e veja a relação de doação de hemácias nos dois sentidos.</p></section>
    <section class="card"><h2>Herança</h2><p class="muted">Consulte quais tipos sanguíneos o bebê pode ter. O sistema combina os genótipos compatíveis com os tipos informados e apresenta uma única distribuição de probabilidades pelo modelo usado no projeto.</p></section>
    <section class="card"><h2>Gravidez</h2><p class="muted">A consulta também mostra possíveis incompatibilidades na gestação, incluindo situações relacionadas ao ABO, ao RhD e a outros anticorpos.</p></section>
    <section class="card"><h2>Aprenda jogando</h2><p class="muted">Teste seus conhecimentos sobre genética com perguntas, dicas, explicações e pontos por acerto. A atividade pode ser usada em sala de aula e não exige cadastro.</p><a class="button" href="<?= htmlspecialchars(app_url('quiz.php'), ENT_QUOTES, 'UTF-8') ?>">Começar o quiz</a></section>
    <section class="card"><h2>Conteúdo educativo</h2><p class="muted">O site explica, em linguagem simples, antígenos, anticorpos, ABO, RhD, herança, raridades, curiosidades, mitos, doação de sangue e incompatibilidades na gestação.</p></section>
</div>
