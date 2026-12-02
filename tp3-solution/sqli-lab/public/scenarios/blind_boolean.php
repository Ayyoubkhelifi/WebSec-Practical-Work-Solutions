<?php

declare(strict_types=1);

require_once __DIR__ . '/../../src/Database.php';
require_once __DIR__ . '/../../src/ScenarioRunner.php';

$mode = ScenarioRunner::resolveMode($_GET['mode'] ?? 'vulnerable');
$rawId = $_GET['id'] ?? '1';

$found = null;
$errorMsg = null;
$sqlDisplay = '';
$boundParams = [];

try {
    $pdo = Database::getConnection();

    if ($mode === 'vulnerable') {
        $sqlDisplay = "SELECT id FROM products WHERE id = $rawId";
        $stmt = $pdo->query($sqlDisplay);
        $row = $stmt->fetch();
        $found = ($row !== false);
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
            $found = ($stmt->fetch() !== false);
        }
    }
} catch (Throwable $e) {
    // Dans un scénario Blind, aucune erreur SQL détaillée n'est affichée côté client
    Database::logServerError('blind_boolean', $e);
    if ($mode === 'vulnerable') {
        $found = false;
    } else {
        http_response_code(500);
        $errorMsg = 'Erreur interne lors de la vérification.';
    }
}

ScenarioRunner::renderHeader('Blind SQLi booléenne', 'blind_boolean', '..');
ScenarioRunner::renderScenarioBanner(
    '5. Blind SQLi booléenne (Boolean-based Blind)',
    'La page n’affiche aucune donnée ni aucune erreur SQL : elle répond uniquement « Produit trouvé » ou « Produit introuvable ». En mode vulnérable, une condition injectée permet d’inférer des informations bit par bit.',
    'GET ?id=...&mode=vulnerable|secure',
    $mode
);
?>

<section class="card">
    <h2>Zone de test</h2>
    <form method="GET" class="test-form">
        <div class="form-row">
            <div class="field">
                <label for="bb-input">Identifiant produit (<code>id</code>)</label>
                <input type="text" id="bb-input" name="id" value="<?= ScenarioRunner::e($rawId) ?>" placeholder="Ex: 1 AND 1=1 ou 1 AND 1=2">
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
            <button type="submit" class="btn">Vérifier</button>
        </div>

        <div class="payload-bar">
            <span>Payloads rapides :</span>
            <button type="button" class="payload-btn" data-target="bb-input" data-payload="1">1 (normal)</button>
            <button type="button" class="payload-btn" data-target="bb-input" data-payload="1 AND 1=1">1 AND 1=1 (Vrai)</button>
            <button type="button" class="payload-btn" data-target="bb-input" data-payload="1 AND 1=2">1 AND 1=2 (Faux)</button>
            <button type="button" class="payload-btn" data-target="bb-input" data-payload="1 AND SUBSTRING((SELECT username FROM users WHERE id=1),1,1)='a'">Inférence lettre 'a'</button>
            <button type="button" class="payload-btn" data-target="bb-input" data-payload="1 AND SUBSTRING((SELECT username FROM users WHERE id=1),1,1)='z'">Inférence lettre 'z'</button>
        </div>
    </form>
</section>

<?php
ScenarioRunner::renderSqlInspector($mode, $sqlDisplay, $boundParams);
?>

<section class="card">
    <h2>Réponse booléenne de l’application</h2>
    <?php if ($errorMsg !== null): ?>
        <div class="alert alert-warn"><?= ScenarioRunner::e($errorMsg) ?></div>
    <?php elseif ($found === true): ?>
        <div class="alert alert-success"><strong>Produit trouvé</strong></div>
    <?php else: ?>
        <div class="alert alert-danger"><strong>Produit introuvable</strong></div>
    <?php endif; ?>
</section>

<?php
ScenarioRunner::renderExplanation(
    'Même sans afficher les lignes ni les erreurs SQL, la différence binaire entre « Produit trouvé » (condition vraie) et « Produit introuvable » (condition fausse) sert d’oracle booléen pour deviner le contenu de la base caractère par caractère.',
    'FILTER_VALIDATE_INT rejette toute expression booléenne ajoutée, et la requête préparée PDO empêche toute évaluation d’une sous-requête ou d’un opérateur AND injecté.'
);

ScenarioRunner::renderFooter('..');
