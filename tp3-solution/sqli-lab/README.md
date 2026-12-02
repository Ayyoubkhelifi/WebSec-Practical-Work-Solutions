# sqli-lab — Laboratoire pédagogique d’injections SQL

Laboratoire interactif développé dans le cadre du TP3 (*Web and Mobile Application Security*, 5e année ingénieur). Il permet d’observer, d’expérimenter et de corriger les sept mécanismes classiques et avancés d’injection SQL dans un environnement Docker isolé.

> **Avertissement de sécurité** : Ce laboratoire contient du code **délibérément vulnérable** à des fins pédagogiques. Il ne doit **jamais** être déployé en production ni exposé sur Internet. Le service web est lié exclusivement à `127.0.0.1:8080`, utilise uniquement des données fictives et un compte MySQL à privilèges restreints (`SELECT` uniquement sur `sqli_lab`).

---

## 1. Architecture du projet

```text
sqli-lab/
├── docker-compose.yml          # Orchestration PHP/Apache + MySQL 8.0 (localhost:8080)
├── Dockerfile                  # Image php:8.3-apache + pdo_mysql + rewrite
├── README.md                   # Documentation technique du laboratoire
├── database/
│   └── init.sql                # Schéma, données fictives et moindre privilège
├── public/
│   ├── index.php               # Accueil, état DB et matrice de validation
│   ├── assets/
│   │   ├── style.css           # Interface responsive (mode vulnérable vs corrigé)
│   │   └── app.js              # Remplissage rapide des payloads de test
│   └── scenarios/
│       ├── numeric.php         # 1. Injection numérique (Activités 1–3)
│       ├── auth.php            # 2. Contournement d’authentification (Activité 4)
│       ├── union.php           # 3. SQLi avec UNION (Activité 5)
│       ├── errors.php          # 4. Injection fondée sur les erreurs (Activité 6)
│       ├── blind_boolean.php   # 5. Blind SQLi booléenne (Activité 7)
│       ├── blind_time.php      # 6. Blind SQLi temporelle (Activité 8)
│       └── order_by.php        # 7. Injection dans ORDER BY (Activité 9)
└── src/
    ├── Database.php            # Connexion PDO (exceptions, emulate_prepares=false) + logs
    └── ScenarioRunner.php      # Layout, inspecteur SQL pédagogique et échappement HTML
```

---

## 2. Démarrage et réinitialisation (Docker)

### Lancer le laboratoire
```bash
cd sqli-lab
docker-compose up -d --build
```
Accéder ensuite à : **http://127.0.0.1:8080**

### Réinitialiser complètement la base de données
```bash
docker-compose down -v
docker-compose up -d --build
```

### Arrêter le laboratoire
```bash
docker-compose down
```

---

## 3. Scénarios et paramètres

| Scénario | Fichier | Paramètres | Mode vulnérable | Mode corrigé |
|---|---|---|---|---|
| 1. Injection numérique | `scenarios/numeric.php` | `GET id`, `mode` | Concaténation dans `WHERE id = $rawId` | `FILTER_VALIDATE_INT` + `PDO::prepare` (`PARAM_INT`) |
| 2. Authentification | `scenarios/auth.php` | `POST username`, `password`, `mode` | Concaténation + `password_plain` | `PDO::prepare` + `password_verify()` (bcrypt) |
| 3. UNION SELECT | `scenarios/union.php` | `GET category_id`, `mode` | Concaténation dans `WHERE category_id = $rawCat` | `FILTER_VALIDATE_INT` + `PDO::prepare` (`PARAM_INT`) |
| 4. Erreurs PDO | `scenarios/errors.php` | `GET q`, `mode` | Concaténation `LIKE '%$query%'` + exception affichée | `PDO::prepare` + message générique + log serveur |
| 5. Blind booléenne | `scenarios/blind_boolean.php` | `GET id`, `mode` | Concaténation sans affichage de lignes | `FILTER_VALIDATE_INT` + `PDO::prepare` (`PARAM_INT`) |
| 6. Blind temporelle | `scenarios/blind_time.php` | `GET id`, `mode` | Concaténation permettant `SLEEP(1)` | `FILTER_VALIDATE_INT` + `PDO::prepare` (`PARAM_INT`) |
| 7. ORDER BY | `scenarios/order_by.php` | `GET sort`, `dir`, `mode` | Concaténation `ORDER BY $rawSort $rawDir` | Liste blanche associative stricte (colonne + `ASC`/`DESC`) |

---

## 4. Comptes fictifs (scénario Authentification)

- `admin` / `Admin@Lab2026!` (rôle : `administrator`)
- `alice` / `AlicePass123!` (rôle : `student`)
- `bob` / `BobPass456!` (rôle : `student`)
