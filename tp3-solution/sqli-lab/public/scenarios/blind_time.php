<?php

declare(strict_types=1);

require_once __DIR__ . '/../../src/Database.php';
require_once __DIR__ . '/../../src/ScenarioRunner.php';

$mode = ScenarioRunner::resolveMode($_GET['mode'] ?? 'vulnerable');
$rawId = $_GET['id'] ?? '1';

$errorMsg = null;
$sqlDisplay = '';
$boundParams = [];
$elapsedMs = 0.0;

$start = hrtime(true);

try {
    $pdo = Database::getConnection();

    if ($mode === 'vulnerable') {
        $sqlDisplay = "SELECT id FROM products WHERE id = $rawId";
        $stmt = $pdo->query($sqlDisplay);
        $stmt->fetch();
    } else {
        $sqlDisplay = 'SELECT id FROM products WHERE id = :id';
        $productId = filter_var($rawId, FILTER_VALIDATE_INT);

        if ($productId === false || $productId < 1) {
            http_response_code(400);
            $errorMsg = 'Identifiant invalide (HTTP 400) : un entier positif est attendu.';
        } else {
            $boundParams = [':id' => $productId];
            $stmt = $pdo->prepare($sqlDisplay);
            $stmt->bindValue(':id', $productId, PDO::PARAM_INT);
            $stmt->execute();
            $stmt->fetch();
        }
    }
} catch (Throwable $e) {
    Database::logServerError('blind_time', $e);
    if ($mode === 'secure') {
        http_response_code(500);
        $errorMsg = 'Erreur interne lors du traitement.';
    }
}

$elapsedMs = (hrtime(true) - $start) / 1_000_000;

ScenarioRunner::renderHeader('Blind SQLi temporelle', 'blind_time', '..');
ScenarioRunner::renderScenarioBanner(
    '6. Blind SQLi temporelle (Time-based Blind)',
    'La réponse HTTP est toujours identique et générique (« Requête traitée »), même si l’enregistrement existe ou non. En mode vulnérable, l’injection de SLEEP(1) crée un retard mesurable qui révèle le résultat d’une condition.',
    'GET ?id=...&mode=vulnerable|secure',
    $mode
);
?>

<section class="card">
    <h2>Zone de test</h2>
    <form method="GET" class="test-form">
        <div class="form-row">
            <div class="field">
                <label for="bt-input">Identifiant produit (<code>id</code>)</label>
                <input type="text" id="bt-input" name="id" value="<?= ScenarioRunner::e($rawId) ?>" placeholder="Ex: 1 ou 1 AND SLEEP(1)">
            </div>
            <div class="field">
                <label>Mode d’exécution</label>
                <div class="mode-toggle">
                    <label class="mode-option opt-vuln">
                        <input type="radio" name="mode" value="vulnerable" <?= $mode === 'vulnerable' ? 'checked' : '' ?>>
                        Vulnérable
                    </label>
                    <label class="mode-option opt-sec">
                        <input type="radio" name="mode" value="secure" <?= $mode === 'secure' ? 'checked' : '' ?>>
                        Corrigé (PDO + Validation)
                    </label>
                </div>
            </div>
            <button type="submit" class="btn">Exécuter &amp; Mesurer</button>
        </div>

        <div class="payload-bar">
            <span>Payloads rapides :</span>
            <button type="button" class="payload-btn" data-target="bt-input" data-payload="1">1 (normal)</button>
            <button type="button" class="payload-btn" data-target="bt-input" data-payload="1 AND SLEEP(1)">1 AND SLEEP(1)</button>
            <button type="button" class="payload-btn" data-target="bt-input" data-payload="1 AND IF(SUBSTRING((SELECT username FROM users WHERE id=1),1,1)='a', SLEEP(1), 0)">IF(...='a', SLEEP(1), 0)</button>
            <button type="button" class="payload-btn" data-target="bt-input" data-payload="1 AND IF(SUBSTRING((SELECT username FROM users WHERE id=1),1,1)='z', SLEEP(1), 0)">IF(...='z', SLEEP(1), 0)</button>
        </div>
    </form>
</section>

<?php
ScenarioRunner::renderSqlInspector($mode, $sqlDisplay, $boundParams);
?>

<section class="card">
    <div class="card-header">
        <h2>Réponse générique &amp; Chronométrie</h2>
        <span class="timing-pill">Temps d’exécution : <?= number_format($elapsedMs, 2, '.', ' ') ?> ms</span>
    </div>

    <?php if ($errorMsg !== null): ?>
        <div class="alert alert-warn"><?= ScenarioRunner::e($errorMsg) ?></div>
    <?php else: ?>
        <div class="alert alert-info">
            <strong>Requête traitée.</strong>
            (Aucune donnée ni différence textuelle n’est renvoyée ; comparez uniquement le temps de réponse.)
        </div>
    <?php endif; ?>
</section>

<?php
ScenarioRunner::renderExplanation(
    'Bien que la réponse textuelle soit toujours identique, MySQL exécute la fonction SLEEP(1) lorsque la condition injectée est vraie. Ce canal auxiliaire temporel (~1000 ms vs quelques ms) suffit pour exfiltrer des données.',
    'La validation stricte d’entier et la requête préparée PDO empêchent l’exécution de toute fonction ou clause conditionnelle injectée : aucun délai artificiel ne peut être déclenché.'
);

ScenarioRunner::renderFooter('..');
