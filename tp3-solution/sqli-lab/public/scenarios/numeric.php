<?php

declare(strict_types=1);

require_once __DIR__ . '/../../src/Database.php';
require_once __DIR__ . '/../../src/ScenarioRunner.php';

$mode = ScenarioRunner::resolveMode($_GET['mode'] ?? 'vulnerable');
$rawId = $_GET['id'] ?? '1';

$rows = [];
$errorMsg = null;
$httpStatus = 200;
$sqlDisplay = '';
$boundParams = [];

try {
    $pdo = Database::getConnection();

    if ($mode === 'vulnerable') {
        $sqlDisplay = "SELECT id, name, email, department FROM students WHERE id = $rawId";
        $stmt = $pdo->query($sqlDisplay);
        $rows = $stmt->fetchAll();
    } else {
        $sqlDisplay = 'SELECT id, name, email, department FROM students WHERE id = :id';
        $validatedId = filter_var($rawId, FILTER_VALIDATE_INT);

        if ($validatedId === false || $validatedId < 1) {
            $httpStatus = 400;
            http_response_code(400);
            $errorMsg = 'Identifiant invalide (HTTP 400) : un entier positif est attendu.';
        } else {
            $boundParams = [':id' => $validatedId];
            $stmt = $pdo->prepare($sqlDisplay);
            $stmt->bindValue(':id', $validatedId, PDO::PARAM_INT);
            $stmt->execute();
            $rows = $stmt->fetchAll();
        }
    }
} catch (Throwable $e) {
    if ($mode === 'vulnerable') {
        $errorMsg = 'Erreur SQL : ' . $e->getMessage();
    } else {
        Database::logServerError('numeric', $e);
        $httpStatus = 500;
        http_response_code(500);
        $errorMsg = 'Une erreur interne est survenue.';
    }
}

ScenarioRunner::renderHeader('Injection numérique', 'numeric', '..');
ScenarioRunner::renderScenarioBanner(
    '1. Injection numérique (table students)',
    'Recherche d’un étudiant par son identifiant numérique transmis dans l’URL. En mode vulnérable, la concaténation directe permet d’injecter des opérateurs booléens comme OR 1=1.',
    'GET ?id=...&mode=vulnerable|secure',
    $mode
);
?>

<section class="card">
    <h2>Zone de test</h2>
    <form method="GET" class="test-form">
        <div class="form-row">
            <div class="field">
                <label for="id-input">Identifiant étudiant (<code>id</code>)</label>
                <input type="text" id="id-input" name="id" value="<?= ScenarioRunner::e($rawId) ?>" placeholder="Ex: 1 ou 1 OR 1=1">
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
            <button type="submit" class="btn">Exécuter</button>
        </div>

        <div class="payload-bar">
            <span>Payloads rapides :</span>
            <button type="button" class="payload-btn" data-target="id-input" data-payload="1">1</button>
            <button type="button" class="payload-btn" data-target="id-input" data-payload="2">2</button>
            <button type="button" class="payload-btn" data-target="id-input" data-payload="1 OR 1=1">1 OR 1=1</button>
            <button type="button" class="payload-btn" data-target="id-input" data-payload="abc">abc</button>
        </div>
    </form>
</section>

<?php
ScenarioRunner::renderSqlInspector(
    $mode,
    $sqlDisplay,
    $boundParams,
    $mode === 'secure' ? 'Validation typée FILTER_VALIDATE_INT + requête préparée PDO::PARAM_INT.' : null
);
?>

<section class="card">
    <div class="card-header">
        <h2>Résultats</h2>
        <span class="entry-chip">Statut HTTP : <?= $httpStatus ?> · <?= count($rows) ?> ligne(s)</span>
    </div>

    <?php if ($errorMsg !== null): ?>
        <div class="alert <?= $mode === 'secure' ? 'alert-warn' : 'alert-danger' ?>">
            <?= ScenarioRunner::e($errorMsg) ?>
        </div>
    <?php elseif (empty($rows)): ?>
        <div class="alert alert-info">Aucun étudiant trouvé pour cet identifiant.</div>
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
    'Comme le paramètre id n’est ni entouré de guillemets ni typé, la chaîne « 1 OR 1=1 » est concaténée directement dans l’arbre syntaxique SQL. La condition WHERE devient toujours vraie et renvoie toute la table.',
    'La validation FILTER_VALIDATE_INT rejette toute entrée qui n’est pas un entier strict (ex. « 1 OR 1=1 » ou « abc »). De plus, la requête préparée PDO sépare structurellement le code SQL de la donnée liée via :id.'
);

ScenarioRunner::renderFooter('..');
