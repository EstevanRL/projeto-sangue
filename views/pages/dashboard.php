<section class="card" id="dashboardProfile" aria-live="polite">
    <div class="profile"><div class="blood-badge" id="dashboardBloodType">...</div><div><h1 id="dashboardGreeting">Carregando seus dados...</h1><p class="muted" id="dashboardDescription">Só um instante.</p></div></div>
</section>
<?php if (($currentUser['perfil'] ?? '') === 'professor'): ?>
<section class="card"><h2>Painel do professor</h2><p class="muted">Crie uma sala, compartilhe o código com sua turma e acompanhe as pontuações no ranking.</p><a class="button" href="<?= htmlspecialchars(app_url('quiz.php'), ENT_QUOTES, 'UTF-8') ?>">Gerenciar salas de quiz</a></section>
<section class="card"><h2>Consulta de tipos sanguíneos</h2><p class="muted">Compare quaisquer dois tipos sanguíneos e consulte a compatibilidade, as probabilidades genéticas dos possíveis filhos e as informações sobre gestação.</p><a class="button" href="<?= htmlspecialchars(app_url('consulta.php'), ENT_QUOTES, 'UTF-8') ?>">Consultar tipos sanguíneos</a></section>
<?php else: ?>
<section class="card"><h2>Consulta entre duas pessoas</h2><p class="muted">Escolha o tipo sanguíneo da outra pessoa. O sistema vai mostrar a relação de doação, os possíveis tipos sanguíneos dos filhos e a situação do fator Rh.</p><a class="button" href="<?= htmlspecialchars(app_url('consulta.php'), ENT_QUOTES, 'UTF-8') ?>">Fazer consulta</a></section>
<?php endif; ?>
<section class="card">
    <h2>Últimas consultas</h2>
    <div id="dashboardHistory" aria-live="polite"><p class="muted">Carregando consultas...</p></div>
</section>
