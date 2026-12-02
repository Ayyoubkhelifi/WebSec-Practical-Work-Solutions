<?php

declare(strict_types=1);

/**
 * Utilitaires partagés pour l'exécution, l'affichage pédagogique et la mise en page
 * des scénarios du laboratoire sqli-lab.
 */
class ScenarioRunner
{
    /**
     * Liste ordonnée des sept scénarios pédagogiques.
     *
     * @return array<string, array<string, string>>
     */
    public static function getScenarios(): array
    {
        return [
            'numeric' => [
                'id'       => 'numeric',
                'title'    => '1. Injection numérique',
                'short'    => 'Injection numérique',
                'activity' => 'Activités 1–3',
                'file'     => 'scenarios/numeric.php',
                'param'    => 'GET id',
            ],
            'auth' => [
                'id'       => 'auth',
                'title'    => '2. Contournement d’authentification',
                'short'    => 'Authentification',
                'activity' => 'Activité 4',
                'file'     => 'scenarios/auth.php',
                'param'    => 'POST username, password',
            ],
            'union' => [
                'id'       => 'union',
                'title'    => '3. SQLi avec UNION',
                'short'    => 'UNION SELECT',
                'activity' => 'Activité 5',
                'file'     => 'scenarios/union.php',
                'param'    => 'GET category_id',
            ],
            'errors' => [
                'id'       => 'errors',
                'title'    => '4. Injection fondée sur les erreurs',
                'short'    => 'Error-based',
                'activity' => 'Activité 6',
                'file'     => 'scenarios/errors.php',
                'param'    => 'GET q',
            ],
            'blind_boolean' => [
                'id'       => 'blind_boolean',
                'title'    => '5. Blind SQLi booléenne',
                'short'    => 'Blind booléenne',
                'activity' => 'Activité 7',
                'file'     => 'scenarios/blind_boolean.php',
                'param'    => 'GET id',
            ],
            'blind_time' => [
                'id'       => 'blind_time',
                'title'    => '6. Blind SQLi temporelle',
                'short'    => 'Blind temporelle',
                'activity' => 'Activité 8',
                'file'     => 'scenarios/blind_time.php',
                'param'    => 'GET id',
            ],
            'order_by' => [
                'id'       => 'order_by',
                'title'    => '7. Injection dans ORDER BY',
                'short'    => 'ORDER BY',
                'activity' => 'Activité 9',
                'file'     => 'scenarios/order_by.php',
                'param'    => 'GET sort, dir',
            ],
        ];
    }

    /**
     * Échappe une chaîne pour un affichage HTML sûr (prévention XSS).
     */
    public static function e(mixed $value): string
    {
        return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    /**
     * Détermine le mode actif ('vulnerable' ou 'secure') depuis la requête.
     */
    public static function resolveMode(string $rawMode = ''): string
    {
        return $rawMode === 'secure' ? 'secure' : 'vulnerable';
    }

    /**
     * Affiche le début du document HTML (head + sidebar + en-tête de page).
     */
    public static function renderHeader(string $pageTitle, string $activeId, string $basePath = '.'): void
    {
        $scenarios = self::getScenarios();
        $isHome = ($activeId === 'home');
        ?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="author" content="SUEgRG9uZQ==">
    <title><?= self::e($pageTitle) ?> — sqli-lab</title>
    <link rel="stylesheet" href="<?= self::e($basePath) ?>/assets/style.css">
</head>
<body>
<div class="lab-shell">
    <aside class="sidebar" aria-label="Navigation des scénarios">
        <div class="brand">
            <a href="<?= self::e($basePath) ?>/index.php" class="brand-link">
                <span class="brand-badge">SQLi</span>
                <div>
                    <strong>sqli-lab</strong>
                    <small>Laboratoire pédagogique</small>
                </div>
            </a>
        </div>

        <nav class="nav-list">
            <a href="<?= self::e($basePath) ?>/index.php" class="nav-item <?= $isHome ? 'active' : '' ?>">
                <span>Accueil &amp; Matrice</span>
                <small>Vue d’ensemble</small>
            </a>
            <div class="nav-section">Scénarios (7)</div>
            <?php foreach ($scenarios as $id => $meta): ?>
                <a href="<?= self::e($basePath . '/' . $meta['file']) ?>"
                   class="nav-item <?= $activeId === $id ? 'active' : '' ?>">
                    <span><?= self::e($meta['short']) ?></span>
                    <small><?= self::e($meta['activity']) ?></small>
                </a>
            <?php endforeach; ?>
        </nav>

        <div class="sidebar-footer">
            <span class="local-pill">Environnement local isolé</span>
            <small>Données fictives uniquement · MySQL moindre privilège</small>
        </div>
    </aside>

    <main class="main-content">
        <?php
    }

    /**
     * Affiche le bandeau de mode (Vulnérable vs Corrigé) et les métadonnées du scénario.
     */
    public static function renderScenarioBanner(
        string $title,
        string $description,
        string $entryPoint,
        string $mode
    ): void {
        $isSecure = ($mode === 'secure');
        ?>
        <header class="page-header">
            <div class="header-top">
                <div>
                    <span class="entry-chip">Point d’entrée : <code><?= self::e($entryPoint) ?></code></span>
                    <h1><?= self::e($title) ?></h1>
                </div>
                <div class="mode-badge <?= $isSecure ? 'mode-secure' : 'mode-vulnerable' ?>">
                    <?= $isSecure ? 'MODE CORRIGÉ (SÉCURISÉ)' : 'MODE VULNÉRABLE' ?>
                </div>
            </div>
            <p class="scenario-desc"><?= self::e($description) ?></p>
        </header>
        <?php
    }

    /**
     * Affiche la représentation pédagogique de la requête SQL exécutée.
     *
     * @param array<string, mixed> $boundParams
     */
    public static function renderSqlInspector(
        string $mode,
        string $sqlDisplay,
        array $boundParams = [],
        ?string $note = null
    ): void {
        $isSecure = ($mode === 'secure');
        ?>
        <section class="card sql-card <?= $isSecure ? 'border-secure' : 'border-vulnerable' ?>">
            <div class="card-header">
                <h2>Représentation pédagogique de la requête SQL</h2>
                <span class="tag <?= $isSecure ? 'tag-secure' : 'tag-vulnerable' ?>">
                    <?= $isSecure ? 'Structure figée (paramétrée / liste blanche)' : 'Concaténation directe (donnée = syntaxe)' ?>
                </span>
            </div>
            <pre class="sql-code"><code><?= self::e($sqlDisplay) ?></code></pre>
            <?php if (!empty($boundParams)): ?>
                <div class="bound-params">
                    <strong>Paramètres liés (transmis séparément du SQL) :</strong>
                    <ul>
                        <?php foreach ($boundParams as $name => $val): ?>
                            <li><code><?= self::e($name) ?></code> = <code><?= self::e(var_export($val, true)) ?></code></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>
            <?php if ($note !== null): ?>
                <p class="sql-note"><?= self::e($note) ?></p>
            <?php endif; ?>
        </section>
        <?php
    }

    /**
     * Affiche le bloc d'explication de la correction.
     */
    public static function renderExplanation(string $vulnMechanism, string $fixExplanation): void
    {
        ?>
        <section class="card explanation-card">
            <h2>Analyse &amp; Explication de la correction</h2>
            <div class="explain-grid">
                <div class="explain-box explain-vuln">
                    <h3>Pourquoi la version vulnérable échoue</h3>
                    <p><?= self::e($vulnMechanism) ?></p>
                </div>
                <div class="explain-box explain-fix">
                    <h3>Pourquoi la correction est structurelle</h3>
                    <p><?= self::e($fixExplanation) ?></p>
                </div>
            </div>
        </section>
        <?php
    }

    /**
     * Affiche la fin du document HTML.
     */
    public static function renderFooter(string $basePath = '.'): void
    {
        ?>
    </main>
</div>
<script src="<?= self::e($basePath) ?>/assets/app.js"></script>
</body>
</html>
        <?php
    }
}
