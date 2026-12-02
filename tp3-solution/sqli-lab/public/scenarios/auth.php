<?php

declare(strict_types=1);

require_once __DIR__ . '/../../src/Database.php';
require_once __DIR__ . '/../../src/ScenarioRunner.php';

$mode = ScenarioRunner::resolveMode($_POST['mode'] ?? ($_GET['mode'] ?? 'vulnerable'));
$username = $_POST['username'] ?? '';
$password = $_POST['password'] ?? '';
$submitted = ($_SERVER['REQUEST_METHOD'] === 'POST');

$authUser = null;
$errorMsg = null;
$sqlDisplay = "SELECT id, username, role FROM users WHERE username = '$username' AND password_plain = '$password'";
$boundParams = [];

if ($submitted) {
    try {
        $pdo = Database::getConnection();

        if ($mode === 'vulnerable') {
            $sqlDisplay = "SELECT id, username, role FROM users WHERE username = '$username' AND password_plain = '$password'";
            $stmt = $pdo->query($sqlDisplay);
            $authUser = $stmt->fetch() ?: null;
        } else {
            $sqlDisplay = 'SELECT id, username, password_hash, role FROM users WHERE username = :username LIMIT 1';
            $boundParams = [':username' => $username];

            $stmt = $pdo->prepare($sqlDisplay);
            $stmt->bindValue(':username', $username, PDO::PARAM_STR);
            $stmt->execute();
            $candidate = $stmt->fetch();

            if ($candidate && password_verify($password, $candidate['password_hash'])) {
                $authUser = [
                    'id'       => $candidate['id'],
                    'username' => $candidate['username'],
                    'role'     => $candidate['role'],
                ];
            }
        }
    } catch (Throwable $e) {
        if ($mode === 'vulnerable') {
            $errorMsg = 'Erreur SQL : ' . $e->getMessage();
        } else {
            Database::logServerError('auth', $e);
            $errorMsg = 'Erreur lors de la tentative de connexion.';
        }
    }
} elseif ($mode === 'secure') {
    $sqlDisplay = 'SELECT id, username, password_hash, role FROM users WHERE username = :username LIMIT 1';
}

ScenarioRunner::renderHeader('Contournement d’authentification', 'auth', '..');
ScenarioRunner::renderScenarioBanner(
    '2. Contournement d’authentification (table users)',
    'Formulaire de connexion utilisant des comptes fictifs (admin / Admin@Lab2026!, alice / AlicePass123!). En mode vulnérable, l’injection dans le champ username neutralise la vérification du mot de passe.',
    'POST username, password, mode',
    $mode
);
?>

<section class="card">
    <h2>Formulaire de connexion</h2>
    <form method="POST" class="test-form">
        <div class="form-row">
            <div class="field">
                <label for="username-input">Nom d’utilisateur (<code>username</code>)</label>
                <input type="text" id="username-input" name="username" value="<?= ScenarioRunner::e($username) ?>" placeholder="Ex: admin ou ' OR '1'='1' -- ">
            </div>
            <div class="field">
                <label for="password-input">Mot de passe (<code>password</code>)</label>
                <input type="text" id="password-input" name="password" value="<?= ScenarioRunner::e($password) ?>" placeholder="Ex: Admin@Lab2026! ou n'importe quoi">
            </div>
        </div>

        <div class="form-row">
            <div class="field">
                <label>Mode d’exécution</label>
                <div class="mode-toggle">
                    <label class="mode-option opt-vuln">
                        <input type="radio" name="mode" value="vulnerable" <?= $mode === 'vulnerable' ? 'checked' : '' ?>>
                        Vulnérable
                    </label>
                    <label class="mode-option opt-sec">
                        <input type="radio" name="mode" value="secure" <?= $mode === 'secure' ? 'checked' : '' ?>>
                        Corrigé (PDO + password_verify)
                    </label>
                </div>
            </div>
            <button type="submit" class="btn">Se connecter</button>
        </div>

        <div class="payload-bar">
            <span>Exemples rapides :</span>
            <button type="button" class="payload-btn"
                    data-target="username-input" data-payload="admin"
                    data-target-2="password-input" data-payload-2="Admin@Lab2026!">
                Connexion légitime (admin)
            </button>
            <button type="button" class="payload-btn"
                    data-target="username-input" data-payload="' OR '1'='1' -- "
                    data-target-2="password-input" data-payload-2="x">
                ' OR '1'='1' -- 
            </button>
            <button type="button" class="payload-btn"
                    data-target="username-input" data-payload="admin' -- "
                    data-target-2="password-input" data-payload-2="x">
                admin' -- 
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
        ? 'Le hash bcrypt est récupéré par requête préparée puis vérifié côté PHP avec password_verify().'
        : 'Attention à l’espace final après « -- » en MySQL : il est indispensable pour ouvrir un commentaire SQL.'
);
?>

<section class="card">
    <h2>Résultat de l’authentification</h2>
    <?php if (!$submitted): ?>
        <div class="alert alert-info">Soumettez le formulaire pour tester l’authentification.</div>
    <?php elseif ($errorMsg !== null): ?>
        <div class="alert alert-danger"><?= ScenarioRunner::e($errorMsg) ?></div>
    <?php elseif ($authUser !== null): ?>
        <div class="alert alert-success">
            Authentification réussie ! Connecté en tant que
            <strong><?= ScenarioRunner::e($authUser['username']) ?></strong>
            (rôle : <code><?= ScenarioRunner::e($authUser['role']) ?></code>, ID #<?= ScenarioRunner::e($authUser['id']) ?>).
        </div>
    <?php else: ?>
        <div class="alert alert-warn">Identifiants invalides : accès refusé.</div>
    <?php endif; ?>
</section>

<?php
ScenarioRunner::renderExplanation(
    'L’apostrophe ferme prématurément la chaîne du nom d’utilisateur, « OR \'1\'=\'1\' » rend la condition vraie, et « --  » (suivi d’un espace) commente la vérification du mot de passe ainsi que le guillemet fermant.',
    'La requête préparée traite « \' OR \'1\'=\'1\' --  » comme un simple nom d’utilisateur littéral introuvable. De plus, les mots de passe sont stockés sous forme de condensats salés (password_hash / password_verify) et jamais en clair.'
);

ScenarioRunner::renderFooter('..');
