<?php if (($currentUser['perfil'] ?? '') === 'professor'): ?>
<section class="card">
    <h1>Consultar tipos sanguíneos</h1>
    <p class="muted">Como sua conta é de professor e não possui um tipo sanguíneo cadastrado, escolha livremente os dois tipos que deseja comparar. O resultado inclui compatibilidade, probabilidades genéticas e informações sobre gestação.</p>
    <form data-ajax-form data-api="<?= htmlspecialchars(app_url('api/consultations/explore.php'), ENT_QUOTES, 'UTF-8') ?>" data-form-kind="result" data-result-target="#consultationResult">
        <div class="grid">
            <div><label for="tipo1">Primeiro tipo sanguíneo</label><select id="tipo1" name="tipo1" required>
                <option value="">Selecione</option><option>A+</option><option>A-</option><option>B+</option><option>B-</option><option>AB+</option><option>AB-</option><option>O+</option><option>O-</option>
            </select></div>
            <div><label for="tipo2">Segundo tipo sanguíneo</label><select id="tipo2" name="tipo2" required>
                <option value="">Selecione</option><option>A+</option><option>A-</option><option>B+</option><option>B-</option><option>AB+</option><option>AB-</option><option>O+</option><option>O-</option>
            </select></div>
        </div>
        <div><label for="gestante">Quem está gestante?</label><select id="gestante" name="gestante" required><option value="tipo1">Primeiro tipo</option><option value="tipo2">Segundo tipo</option></select></div>
        <div class="form-message" data-form-message role="status" aria-live="polite"></div>
        <div class="form-actions"><button type="submit">Calcular compatibilidade e probabilidades</button><a class="button secondary" href="<?= htmlspecialchars(app_url('explorar.php'), ENT_QUOTES, 'UTF-8') ?>">Explorar outras combinações</a></div>
    </form>
</section>
<?php else: ?>
<section class="card">
    <h1>Consulta com seu tipo</h1>
    <p class="muted">Seu tipo sanguíneo cadastrado: <strong id="userBloodType">Carregando...</strong></p>
    <form data-ajax-form data-api="<?= htmlspecialchars(app_url('api/consultations/compare.php'), ENT_QUOTES, 'UTF-8') ?>" data-form-kind="result" data-result-target="#consultationResult">
        <div><label for="tipo_outra">Tipo sanguíneo da outra pessoa</label><select id="tipo_outra" name="tipo_outra" required>
            <option value="">Selecione</option><option>A+</option><option>A-</option><option>B+</option><option>B-</option><option>AB+</option><option>AB-</option><option>O+</option><option>O-</option>
        </select></div>
        <div><label for="gestante">Quem está gestante?</label><select id="gestante" name="gestante" required><option value="usuario">Eu (tipo cadastrado)</option><option value="outra">A outra pessoa</option></select></div>
        <div class="form-message" data-form-message role="status" aria-live="polite"></div>
        <div class="form-actions"><button type="submit">Consultar</button><a class="button secondary" href="<?= htmlspecialchars(app_url('explorar.php'), ENT_QUOTES, 'UTF-8') ?>">Explorar outras combinações</a></div>
    </form>
</section>
<?php endif; ?>
<section id="consultationResult" aria-live="polite"></section>
