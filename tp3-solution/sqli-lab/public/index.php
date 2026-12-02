<?php

declare(strict_types=1);

require_once __DIR__ . '/../src/Database.php';
require_once __DIR__ . '/../src/ScenarioRunner.php';

$dbStatus = 'OK';
$dbCounts = [];
$dbError = null;

try {
    $pdo = Database::getConnection();
    foreach (['students', 'users', 'products', 'lab_secrets'] as $table) {
        $count = (int) $pdo->query("SELECT COUNT(*) FROM `$table`")->fetchColumn();
        $dbCounts[$table] = $count;
    }
} catch (Throwable $e) {
    $dbStatus = 'ERREUR';
    $dbError = $e->getMessage();
}

$scenarios = ScenarioRunner::getScenarios();

ScenarioRunner::renderHeader('Accueil', 'home', '.');
?>

<header class="page-header">
    <div class="header-top">
        <div>
            <span class="entry-chip">TP3 — Web &amp; Mobile Application Security</span>
            <h1>sqli-lab : Laboratoire pédagogique d’injections SQL</h1>
        </div>
        <div class="mode-badge mode-secure">ACCÈS LOCAL ISOLÉ</div>
    </div>
    <p class="scenario-desc">
        Environnement contrôlé permettant de comprendre les mécanismes d’injection SQL,
        d’observer la transformation d’une donnée en syntaxe SQL, puis de comparer
        chaque cas avec une correction structurelle (requêtes préparées PDO, validation typée, liste blanche).
    </p>
</header>

<section class="card">
    <h2>État de la base de données MySQL</h2>
    <?php if ($dbStatus === 'OK'): ?>
        <div class="alert alert-success">
            Connexion PDO établie avec succès (utilisateur à droits restreints <code>lab_user</code>, privilège <code>SELECT</code> uniquement).
        </div>
        <div class="payload-bar">
            <?php foreach ($dbCounts as $table => $cnt): ?>
                <span class="entry-chip"><code><?= ScenarioRunner::e($table) ?></code> : <?= $cnt ?> lignes</span>
            <?php endforeach; ?>
        </div>
    <?php else: ?>
        <div class="alert alert-danger">
            Impossible de se connecter à MySQL : <?= ScenarioRunner::e($dbError) ?>
        </div>
    <?php endif; ?>
</section>

<section class="card">
    <h2>Les 7 scénarios du laboratoire</h2>
    <div class="scenario-grid">
        <?php foreach ($scenarios as $meta): ?>
            <a class="scenario-tile" href="<?= ScenarioRunner::e($meta['file']) ?>">
                <div>
                    <span class="entry-chip"><?= ScenarioRunner::e($meta['activity']) ?></span>
                    <h3><?= ScenarioRunner::e($meta['title']) ?></h3>
                </div>
                <p>Paramètre : <code><?= ScenarioRunner::e($meta['param']) ?></code></p>
            </a>
        <?php endforeach; ?>
    </div>
</section>

<section class="card">
    <h2>Matrice de validation attendue</h2>
    <table class="data-table">
        <thead>
            <tr>
                <th>Test</th>
                <th>Attendu vulnérable</th>
                <th>Attendu corrigé</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td>Identifiant valide</td>
                <td>Résultat demandé</td>
                <td>Même résultat</td>
            </tr>
            <tr>
                <td><code>1 OR 1=1</code></td>
                <td>Sélection élargie possible</td>
                <td>Entrée rejetée ou traitée comme donnée</td>
            </tr>
            <tr>
                <td><code>UNION</code></td>
                <td>Ligne ajoutée possible</td>
                <td>Aucune donnée injectée</td>
            </tr>
            <tr>
                <td>Entrée malformée</td>
                <td>Erreur SQL possible</td>
                <td>Aucune interprétation SQL</td>
            </tr>
            <tr>
                <td>Blind booléenne</td>
                <td>Réponse conditionnelle observable</td>
                <td>Pas d’inférence par injection</td>
            </tr>
            <tr>
                <td>Blind temporelle</td>
                <td>Retard SQL observable</td>
                <td>Pas de retard déclenché par injection</td>
            </tr>
            <tr>
                <td><code>ORDER BY</code> non autorisé</td>
                <td>Structure SQL modifiable</td>
                <td>Tri limité à la liste blanche</td>
            </tr>
        </tbody>
    </table>
</section>

<?php
ScenarioRunner::renderFooter('.');
