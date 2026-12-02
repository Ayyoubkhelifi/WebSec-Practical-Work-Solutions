<?php

declare(strict_types=1);

require_once __DIR__ . '/../../src/Database.php';
require_once __DIR__ . '/../../src/ScenarioRunner.php';

$mode = ScenarioRunner::resolveMode($_GET['mode'] ?? 'vulnerable');
$rawSort = $_GET['sort'] ?? 'name';
$rawDir = $_GET['dir'] ?? 'ASC';

$rows = [];
$errorMsg = null;
$sqlDisplay = '';
$boundParams = [];

$allowedColumns = [
    'id'    => 'id',
    'name'  => 'name',
    'price' => 'price',
];
$allowedDirections = [
    'ASC'  => 'ASC',
    'DESC' => 'DESC',
];

try {
    $pdo = Database::getConnection();

    if ($mode === 'vulnerable') {
        $sqlDisplay = "SELECT id, name, price, category_id FROM products ORDER BY $rawSort $rawDir";
        $stmt = $pdo->query($sqlDisplay);
        $rows = $stmt->fetchAll();
    } else {
        $safeColumn = $allowedColumns[$rawSort] ?? 'name';
        $safeDir = $allowedDirections[strtoupper($rawDir)] ?? 'ASC';
        $sqlDisplay = "SELECT id, name, price, category_id FROM products ORDER BY $safeColumn $safeDir";

        $stmt = $pdo->query($sqlDisplay);
        $rows = $stmt->fetchAll();
    }
} catch (Throwable $e) {
    if ($mode === 'vulnerable') {
        $errorMsg = 'Erreur SQL : ' . $e->getMessage();
    } else {
        Database::logServerError('order_by', $e);
        http_response_code(500);
        $errorMsg = 'Erreur interne lors du tri.';
    }
}

ScenarioRunner::renderHeader('Injection dans ORDER BY', 'order_by', '..');
ScenarioRunner::renderScenarioBanner(
    '7. Injection dans ORDER BY (identifiants SQL structurels)',
    'Tri dynamique du catalogue de produits. PDO ne peut pas lier des noms de colonnes ni des mots-clés (ASC/DESC) via des paramètres préparés ; la protection repose sur une liste blanche stricte.',
    'GET ?sort=...&dir=ASC|DESC&mode=vulnerable|secure',
    $mode
);
?>

<section class="card">
    <h2>Zone de test</h2>
    <form method="GET" class="test-form">
        <div class="form-row">
            <div class="field">
                <label for="sort-input">Colonne de tri (<code>sort</code>)</label>
                <input type="text" id="sort-input" name="sort" value="<?= ScenarioRunner::e($rawSort) ?>" placeholder="Ex: name, price ou (SELECT IF(1=1, id, price))">
            </div>
            <div class="field">
                <label for="dir-input">Direction (<code>dir</code>)</label>
                <input type="text" id="dir-input" name="dir" value="<?= ScenarioRunner::e($rawDir) ?>" placeholder="ASC ou DESC">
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
                        Corrigé (Liste blanche stricte)
                    </label>
                </div>
            </div>
            <button type="submit" class="btn">Trier</button>
        </div>

        <div class="payload-bar">
            <span>Payloads rapides :</span>
            <button type="button" class="payload-btn"
                    data-target="sort-input" data-payload="name"
                    data-target-2="dir-input" data-payload-2="ASC">
                name ASC
            </button>
            <button type="button" class="payload-btn"
                    data-target="sort-input" data-payload="price"
                    data-target-2="dir-input" data-payload-2="DESC">
                price DESC
            </button>
            <button type="button" class="payload-btn"
                    data-target="sort-input" data-payload="(CASE WHEN (SELECT 1=1) THEN price ELSE name END)"
                    data-target-2="dir-input" data-payload-2="ASC">
                CASE WHEN (1=1) THEN price ELSE name
            </button>
            <button type="button" class="payload-btn"
                    data-target="sort-input" data-payload="non_existent_col"
                    data-target-2="dir-input" data-payload-2="INVALID">
                Colonne/dir non autorisés
            </button>
        </div>
    </form>
</section>

<?php
ScenarioRunner::renderSqlInspector(
    $mode,
    $sqlDisplay,
    $boundParams,
    $mode === 'secure'
        ? 'Seules les valeurs exactes présentes dans les tableaux associatifs $allowedColumns et $allowedDirections peuvent atteindre la requête.'
        : null
);
?>

<section class="card">
    <h2>Catalogue trié (<?= count($rows) ?> produit(s))</h2>
    <?php if ($errorMsg !== null): ?>
        <div class="alert alert-danger"><?= ScenarioRunner::e($errorMsg) ?></div>
    <?php else: ?>
        <table class="data-table">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Nom</th>
                    <th>Prix</th>
                    <th>Catégorie</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($rows as $row): ?>
                    <tr>
                        <td><?= ScenarioRunner::e($row['id']) ?></td>
                        <td><?= ScenarioRunner::e($row['name']) ?></td>
                        <td><?= ScenarioRunner::e($row['price']) ?> €</td>
                        <td><?= ScenarioRunner::e($row['category_id']) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</section>

<?php
ScenarioRunner::renderExplanation(
    'Un marqueur PDO (:col) représente une valeur littérale (comme une chaîne), jamais un identifiant SQL ou un mot-clé. Concaténer directement $sort ou $dir permet d’injecter une expression CASE WHEN conditionnelle qui révèle des données via l’ordre des lignes.',
    'La liste blanche associe uniquement des clés connues (id, name, price et ASC, DESC) à des chaînes codées en dur côté serveur. Toute autre entrée retombe sur une valeur par défaut sûre (name ASC).'
);

ScenarioRunner::renderFooter('..');
