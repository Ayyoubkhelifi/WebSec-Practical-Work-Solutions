<?php

declare(strict_types=1);

require_once __DIR__ . '/../../src/Database.php';
require_once __DIR__ . '/../../src/ScenarioRunner.php';

$mode = ScenarioRunner::resolveMode($_GET['mode'] ?? 'vulnerable');
$rawCat = $_GET['category_id'] ?? '1';

$rows = [];
$errorMsg = null;
$sqlDisplay = '';
$boundParams = [];

try {
    $pdo = Database::getConnection();

    if ($mode === 'vulnerable') {
        $sqlDisplay = "SELECT id, name, price FROM products WHERE category_id = $rawCat";
        $stmt = $pdo->query($sqlDisplay);
        $rows = $stmt->fetchAll();
    } else {
        $sqlDisplay = 'SELECT id, name, price FROM products WHERE category_id = :category_id';
        $catId = filter_var($rawCat, FILTER_VALIDATE_INT);

        if ($catId === false || $catId < 1) {
            http_response_code(400);
            $errorMsg = 'Catégorie invalide (HTTP 400) : un entier positif est requis.';
        } else {
            $boundParams = [':category_id' => $catId];
            $stmt = $pdo->prepare($sqlDisplay);
            $stmt->bindValue(':category_id', $catId, PDO::PARAM_INT);
            $stmt->execute();
            $rows = $stmt->fetchAll();
        }
    }
} catch (Throwable $e) {
    if ($mode === 'vulnerable') {
        $errorMsg = 'Erreur SQL : ' . $e->getMessage();
    } else {
        Database::logServerError('union', $e);
        http_response_code(500);
        $errorMsg = 'Erreur interne lors de la consultation du catalogue.';
    }
}

ScenarioRunner::renderHeader('SQLi avec UNION', 'union', '..');
ScenarioRunner::renderScenarioBanner(
    '3. SQLi avec UNION (tables products & lab_secrets)',
    'Affichage des produits d’une catégorie. En mode vulnérable, l’opérateur UNION SELECT permet de combiner les résultats d’une seconde requête (même nombre de colonnes) pour extraire des données d’autres tables fictives.',
    'GET ?category_id=...&mode=vulnerable|secure',
    $mode
);
?>

<section class="card">
    <h2>Zone de test</h2>
    <form method="GET" class="test-form">
        <div class="form-row">
            <div class="field">
                <label for="cat-input">Identifiant de catégorie (<code>category_id</code>)</label>
                <input type="text" id="cat-input" name="category_id" value="<?= ScenarioRunner::e($rawCat) ?>" placeholder="Ex: 1 ou -1 UNION SELECT 101, 'Produit fictif', 99.99">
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
            <button type="submit" class="btn">Rechercher</button>
        </div>

        <div class="payload-bar">
            <span>Payloads rapides :</span>
            <button type="button" class="payload-btn" data-target="cat-input" data-payload="1">1 (catégorie valide)</button>
            <button type="button" class="payload-btn" data-target="cat-input" data-payload="-1 UNION SELECT 101, 'Produit fictif', 99.99">-1 UNION SELECT 101, 'Produit fictif', 99.99</button>
            <button type="button" class="payload-btn" data-target="cat-input" data-payload="-1 UNION SELECT id, label, 0 FROM lab_secrets">-1 UNION SELECT id, label, 0 FROM lab_secrets</button>
            <button type="button" class="payload-btn" data-target="cat-input" data-payload="-1 UNION SELECT id, secret_value, 0 FROM lab_secrets">-1 UNION SELECT id, secret_value, 0 FROM lab_secrets</button>
        </div>
    </form>
</section>

<?php
ScenarioRunner::renderSqlInspector($mode, $sqlDisplay, $boundParams);
?>

<section class="card">
    <h2>Résultats (<?= count($rows) ?> ligne(s))</h2>
    <?php if ($errorMsg !== null): ?>
        <div class="alert <?= $mode === 'secure' ? 'alert-warn' : 'alert-danger' ?>">
            <?= ScenarioRunner::e($errorMsg) ?>
        </div>
    <?php elseif (empty($rows)): ?>
        <div class="alert alert-info">Aucun produit trouvé dans cette catégorie.</div>
    <?php else: ?>
        <table class="data-table">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Nom / Donnée extraite</th>
                    <th>Prix</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($rows as $row): ?>
                    <tr>
                        <td><?= ScenarioRunner::e($row['id']) ?></td>
                        <td><?= ScenarioRunner::e($row['name']) ?></td>
                        <td><?= ScenarioRunner::e($row['price']) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</section>

<?php
ScenarioRunner::renderExplanation(
    'La requête initiale sélectionne 3 colonnes (id, name, price). En injectant « -1 UNION SELECT ... » avec exactement 3 colonnes compatibles, l’attaquant fusionne le résultat d’une table arbitraire (ex. lab_secrets) dans la réponse affichée.',
    'La validation FILTER_VALIDATE_INT refuse toute chaîne contenant UNION. Même sans validation préalable, la requête préparée PDO lie :category_id comme une valeur scalaire et empêche l’ajout de toute clause UNION.'
);

ScenarioRunner::renderFooter('..');
