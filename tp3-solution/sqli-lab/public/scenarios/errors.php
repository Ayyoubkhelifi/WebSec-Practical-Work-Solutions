<?php

declare(strict_types=1);

require_once __DIR__ . '/../../src/Database.php';
require_once __DIR__ . '/../../src/ScenarioRunner.php';

$mode = ScenarioRunner::resolveMode($_GET['mode'] ?? 'vulnerable');
$query = $_GET['q'] ?? 'Ahmed';

$rows = [];
$clientError = null;
$serverLogPreview = null;
$sqlDisplay = '';
$boundParams = [];

try {
    $pdo = Database::getConnection();

    if ($mode === 'vulnerable') {
        $sqlDisplay = "SELECT id, name, email, department FROM students WHERE name LIKE '%$query%'";
        $stmt = $pdo->query($sqlDisplay);
        $rows = $stmt->fetchAll();
    } else {
        $sqlDisplay = 'SELECT id, name, email, department FROM students WHERE name LIKE :q';
        $likeValue = '%' . $query . '%';
        $boundParams = [':q' => $likeValue];

        $stmt = $pdo->prepare($sqlDisplay);
        $stmt->bindValue(':q', $likeValue, PDO::PARAM_STR);
        $stmt->execute();
        $rows = $stmt->fetchAll();
    }
} catch (Throwable $e) {
    if ($mode === 'vulnerable') {
        // Comportement vulnérable : exposition directe de l'exception PDO et du contexte
        $clientError = sprintf(
            "PDOException [%s] : %s\nFichier : %s (ligne %d)",
            $e->getCode(),
            $e->getMessage(),
            $e->getFile(),
            $e->getLine()
        );
    } else {
        Database::logServerError('errors', $e);
        http_response_code(500);
        $clientError = 'Une erreur technique est survenue. Veuillez réessayer ultérieurement.';
        $serverLogPreview = sprintf('[%s] [errors] %s', date('H:i:s'), $e->getMessage());
    }
}

ScenarioRunner::renderHeader('Injection fondée sur les erreurs', 'errors', '..');
ScenarioRunner::renderScenarioBanner(
    '4. Injection fondée sur les erreurs (Error-based SQLi)',
    'Recherche textuelle d’étudiants par nom. En mode vulnérable, les détails complets des exceptions PDO sont renvoyés au navigateur, révélant la structure SQL et des chemins serveur.',
    'GET ?q=...&mode=vulnerable|secure',
    $mode
);
?>

<section class="card">
    <h2>Zone de test</h2>
    <form method="GET" class="test-form">
        <div class="form-row">
            <div class="field">
                <label for="q-input">Terme de recherche (<code>q</code>)</label>
                <input type="text" id="q-input" name="q" value="<?= ScenarioRunner::e($query) ?>" placeholder="Ex: Ahmed ou '">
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
                        Corrigé (PDO + Journalisation serveur)
                    </label>
                </div>
            </div>
            <button type="submit" class="btn">Rechercher</button>
        </div>

        <div class="payload-bar">
            <span>Payloads rapides :</span>
            <button type="button" class="payload-btn" data-target="q-input" data-payload="Ahmed">Ahmed</button>
            <button type="button" class="payload-btn" data-target="q-input" data-payload="'">' (apostrophe)</button>
            <button type="button" class="payload-btn" data-target="q-input" data-payload="' AND EXTRACTVALUE(1, CONCAT(0x7e, DATABASE())) -- ">EXTRACTVALUE(DATABASE())</button>
        </div>
    </form>
</section>

<?php
ScenarioRunner::renderSqlInspector($mode, $sqlDisplay, $boundParams);
?>

<section class="card">
    <h2>Réponse envoyée au client</h2>
    <?php if ($clientError !== null): ?>
        <div class="alert <?= $mode === 'secure' ? 'alert-warn' : 'alert-danger' ?>">
            <pre style="margin:0; white-space:pre-wrap;"><?= ScenarioRunner::e($clientError) ?></pre>
        </div>
        <?php if ($serverLogPreview !== null): ?>
            <div class="alert alert-info">
                <strong>Journal technique côté serveur (non visible par l’utilisateur final) :</strong><br>
                <code><?= ScenarioRunner::e($serverLogPreview) ?></code>
            </div>
        <?php endif; ?>
    <?php elseif (empty($rows)): ?>
        <div class="alert alert-info">Aucun étudiant correspondant à « <?= ScenarioRunner::e($query) ?> ».</div>
    <?php else: ?>
        <table class="data-table">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Nom</th>
                    <th>Email</th>
                    <th>Département</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($rows as $row): ?>
                    <tr>
                        <td><?= ScenarioRunner::e($row['id']) ?></td>
                        <td><?= ScenarioRunner::e($row['name']) ?></td>
                        <td><?= ScenarioRunner::e($row['email']) ?></td>
                        <td><?= ScenarioRunner::e($row['department']) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</section>

<?php
ScenarioRunner::renderExplanation(
    'Un simple caractère « \' » casse la syntaxe SQL et provoque une PDOException. L’affichage brut du message d’erreur divulgue le SGBD (MySQL), le nom de la table/colonne, le chemin du script PHP et facilite même l’extraction via EXTRACTVALUE().',
    'La requête préparée PDO traite l’apostrophe « \' » comme un caractère ordinaire dans :q sans aucune erreur de syntaxe. En complément, les erreurs techniques sont journalisées côté serveur et remplacées par un message générique côté client.'
);

ScenarioRunner::renderFooter('..');
