# TP 03 — Guide de solution complet : Injections SQL (SQLi) & Laboratoire `sqli-lab`

Ce guide couvre l'ensemble du TP3 (*Web and Mobile Application Security*, 5e année ingénieur) :
- la **marche à suivre pratique** pour chaque activité (Activités 1 à 9) sur le laboratoire `sqli-lab` ;
- les **réponses complètes et détaillées à toutes les questions** (**Q1 à Q36**) ;
- le **protocole d'expérimentation** et la **matrice de validation** (vulnérable vs corrigé).

> **Emplacement du projet :** `tp3-solution/sqli-lab/`
> **Démarrage Docker :**
> ```powershell
> cd "C:\Users\Ayoub\StudioProjects\WebSec TP\tp3-solution\sqli-lab"
> docker-compose up -d --build
> ```
> Ouvrir ensuite **http://127.0.0.1:8080** dans le navigateur (accès local uniquement).
> Pour réinitialiser la base : `docker-compose down -v && docker-compose up -d --build`.

---

## PARTIE I — Fondamentaux des injections SQL

### Activité 1. Comprendre les échanges PHP–MySQL

**Pratique dans `sqli-lab` :**
1. La base `sqli_lab` et la table `students` sont créées automatiquement par `database/init.sql`.
2. La connexion PDO est gérée dans `src/Database.php` avec `PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION` et `PDO::ATTR_EMULATE_PREPARES => false`.
3. Ouvrir `http://127.0.0.1:8080/scenarios/numeric.php?id=1&mode=vulnerable`, puis inspecter l'onglet **Réseau (Network)** des DevTools : on observe la requête `GET /scenarios/numeric.php?id=1&mode=vulnerable` et le code `200 OK`.

#### Q1. Quel rôle joue PDO ?
**PDO (PHP Data Objects)** est une couche d'abstraction d'accès aux bases de données en PHP. Elle fournit une interface uniforme pour se connecter à différents SGBD (ici MySQL via le pilote `pdo_mysql`), configurer la gestion des erreurs par exceptions (`PDO::ERRMODE_EXCEPTION`), exécuter des requêtes, récupérer les résultats (`fetchAll(PDO::FETCH_ASSOC)`) et surtout **séparer la structure SQL des données** grâce aux requêtes préparées (`prepare()` / `bindValue()` / `execute()`).

#### Q2. La valeur de `id` reçue dans l'URL est-elle fiable ?
**Non.** Tout paramètre provenant du client (`$_GET`, `$_POST`, `$_COOKIE`, en-têtes HTTP) est **non fiable par nature**. L'utilisateur peut modifier librement l'URL dans la barre d'adresse, via les DevTools, `curl` ou un proxy intercepteur (Burp Suite), sans passer par le formulaire HTML.

#### Q3. Quelle différence entre structure SQL et valeurs des paramètres ?
- **Structure SQL (code)** : mots-clés (`SELECT`, `FROM`, `WHERE`, `OR`, `UNION`, `ORDER BY`), noms de tables/colonnes, opérateurs et syntaxe formant l'arbre syntaxique (AST) de la requête.
- **Valeurs des paramètres (données)** : constantes scalaires (entier `1`, chaîne `'Ahmed'`) comparées ou insérées par la requête, qui ne doivent **jamais** modifier la grammaire SQL.

#### Q4. Quelles erreurs de programmation permettraient de modifier le comportement SQL ?
- Concaténer ou interpoler directement une entrée utilisateur dans une chaîne SQL (`"SELECT ... WHERE id = $id"` ou `'...' . $_GET['q']`).
- Ne pas valider le type/domaine attendu (ex. accepter une chaîne dans un paramètre censé être un entier).
- Activer l'émulation des requêtes préparées sans précaution ou construire dynamiquement des clauses structurelles (`ORDER BY`, noms de colonnes/tables) sans liste blanche.

---

### Activité 2. Identifier une SQLi

**Pratique dans `sqli-lab` (`scenarios/numeric.php`, mode `vulnerable`) :**
1. Tester `id=1` → retourne uniquement l'étudiant #1 (`Ahmed Benali`).
2. Tester `id=1 OR 1=1` → la requête devient `SELECT id, name, email, department FROM students WHERE id = 1 OR 1=1` et retourne **tous les étudiants** de la table.

#### Q5. Pourquoi `OR 1=1` change-t-il le résultat ?
En SQL, l'opérateur `OR` évalue une disjonction logique. Comme `1=1` est une tautologie (toujours vraie), la clause `WHERE id = 1 OR 1=1` est **vraie pour chaque ligne** de la table `students`, ce qui annule le filtrage sur l'identifiant.

#### Q6. Quelle est la cause racine ?
La cause racine est la **confusion entre code et donnée** due à la **concaténation directe** de `$_GET['id']` dans la chaîne SQL avant son analyse (parsing) par MySQL. L'entrée utilisateur est interprétée comme de la syntaxe SQL au lieu d'être traitée comme une valeur littérale.

#### Q7. Quels impacts sur la confidentialité ?
- **Divulgation non autorisée de données** : accès à l'ensemble des enregistrements d'une table (ici tous les étudiants, leurs emails et départements) au lieu d'un seul.
- En combinant avec d'autres techniques (`UNION`, sous-requêtes), possibilité d'exfiltrer d'autres tables sensibles de la base (identifiants, secrets, données personnelles).

#### Q8. Masquer le champ côté HTML corrigerait-il le problème ?
**Non.** Un champ `hidden`, `disabled`, `readonly` ou une validation JavaScript côté client n'offre aucune sécurité : un attaquant modifie directement la requête HTTP (URL, DevTools, `curl`, Burp Suite). La défense doit impérativement être appliquée **côté serveur**.

---

### Activité 3. Corriger avec PDO

**Pratique dans `sqli-lab` (`scenarios/numeric.php`, mode `secure`) :**
- `id=1` → retourne l'étudiant #1 (HTTP 200).
- `id=2` → retourne l'étudiant #2 (HTTP 200).
- `id=1 OR 1=1` → rejeté par `FILTER_VALIDATE_INT` avec **HTTP 400** (« Identifiant invalide »).
- `id=abc` → rejeté avec **HTTP 400**.

#### Q9. Différence entre validation et requête préparée ?
- **Validation** (`filter_var` / `FILTER_VALIDATE_INT`) : contrôle métier/format en amont qui vérifie que l'entrée respecte le type et les bornes attendus (ex. entier ≥ 1) et rejette les entrées invalides (HTTP 400).
- **Requête préparée** (`prepare()` + `bindValue()`) : mécanisme structurel au niveau du protocole SGBD qui compile d'abord le squelette SQL avec des marqueurs (`:id`), puis transmet la valeur séparément. La donnée ne peut jamais devenir syntaxe SQL.

#### Q10. Pourquoi la validation seule ne suffit-elle pas ?
Parce que de nombreux champs légitimes (noms avec apostrophe comme `O'Connor`, adresses email, champs de recherche libre, mots de passe) **doivent accepter** des caractères spéciaux (`'`, `"`, `;`, `--`). On ne peut pas les rejeter sans casser la fonctionnalité ; seule la requête préparée garantit leur traitement sûr comme données littérales. De plus, la validation est sujette aux oublis ou erreurs de regex (approche par liste noire fragile).

#### Q11. Comment sécuriser les noms de colonnes ou les directions de tri ?
Les marqueurs PDO (`:param`) ne peuvent lier que des **valeurs**, jamais des identifiants SQL (noms de colonnes, tables) ni des mots-clés (`ASC`, `DESC`). Il faut utiliser une **liste blanche stricte** côté serveur (tableau associatif de correspondance entre la valeur reçue et une constante codée en dur, avec valeur par défaut sûre).

---

## PARTIE II — Techniques classiques de SQLi

### Activité 4. Contournement d'authentification

**Pratique dans `sqli-lab` (`scenarios/auth.php`) :**
1. Mode `vulnerable` :
   - Connexion légitime : `admin` / `Admin@Lab2026!` → succès.
   - Injection : `username = ' OR '1'='1' -- ` (avec un espace après `--`), `password = x` → authentifié en tant que `admin` sans connaître le mot de passe !
2. Mode `secure` :
   - `username = ' OR '1'='1' -- ` → accès refusé (la chaîne est recherchée littéralement comme nom d'utilisateur).
   - `admin` / `Admin@Lab2026!` → succès via `password_verify()`.

#### Q12. Comment l'injection modifie-t-elle la condition d'authentification ?
En saisissant `' OR '1'='1' -- ` dans `username`, la requête devient :
```sql
SELECT id, username, role FROM users WHERE username = '' OR '1'='1' -- ' AND password_plain = 'x'
```
L'apostrophe ferme la chaîne `username = ''`, la clause `OR '1'='1'` rend la condition vraie pour toutes les lignes, et `-- ` neutralise la vérification du mot de passe. `fetch()` renvoie alors le premier utilisateur de la table (souvent `admin`).

#### Q13. Quel est le rôle du commentaire `-- ` suivi d'un espace en MySQL ?
En MySQL, `--` n'ouvre un commentaire jusqu'à la fin de la ligne **que s'il est suivi d'au moins un caractère d'espacement** (espace, tabulation ou saut de ligne). Cela permet d'ignorer tout le reste de la requête originale (`' AND password_plain = '...'`), évitant ainsi une erreur de syntaxe sur le guillemet fermant restant.

#### Q14. Pourquoi ne pas stocker les mots de passe en clair ?
Si la base de données est compromise (via une SQLi, une fuite de sauvegarde ou un accès illégitime), tous les mots de passe sont immédiatement lisibles et réutilisables (y compris sur d'autres services par réutilisation de mots de passe). Ils doivent être hachés avec un algorithme lent et salé (`password_hash()` avec bcrypt/Argon2id).

#### Q15. Pourquoi le hachage et les requêtes préparées sont-ils complémentaires ?
- Les **requêtes préparées** protègent le **canal d'accès** (empêchent le contournement de la clause `WHERE` et l'extraction de la table `users`).
- Le **hachage (`password_hash` / `password_verify`)** protège les **secrets au repos** : même si un attaquant parvient à lire la table (autre faille, sauvegarde exposée), il n'obtient pas les mots de passe en clair. C'est le principe de **défense en profondeur**.

---

### Activité 5. SQLi avec UNION

**Pratique dans `sqli-lab` (`scenarios/union.php`) :**
1. Mode `vulnerable` :
   - `category_id=1` → affiche les produits de la catégorie 1.
   - `category_id=-1 UNION SELECT 101, 'Produit fictif', 99.99` → ajoute la ligne fictive `101 | Produit fictif | 99.99`.
   - `category_id=-1 UNION SELECT id, secret_value, 0 FROM lab_secrets` → extrait `FLAG{sqli_lab_fictif_union_ok}`.
2. Mode `secure` : `category_id=-1 UNION ...` est rejeté (HTTP 400).

#### Q16. Pourquoi le même nombre de colonnes est-il nécessaire ?
L'opérateur SQL `UNION` fusionne verticalement deux ensembles de résultats dans une même table résultante. Le moteur SQL exige donc que les deux `SELECT` produisent exactement **le même nombre de colonnes** (et des types compatibles) ; sinon MySQL lève l'erreur `The used SELECT statements have a different number of columns`.

#### Q17. Comment `UNION` peut-il divulguer des données ?
Dès que le résultat de la requête vulnérable est affiché dans la page HTML/JSON, l'attaquant peut rendre la première partie vide (ex. `category_id=-1`) et utiliser `UNION SELECT` pour interroger d'autres tables de la base (ou `information_schema`, `DATABASE()`, `VERSION()`) et afficher leurs valeurs à la place des colonnes attendues.

#### Q18. Comment le moindre privilège MySQL réduit-il l'impact ?
Dans `sqli-lab` (`init.sql`), l'utilisateur `lab_user` ne dispose que du privilège `SELECT` sur la base `sqli_lab` (pas de `INSERT/UPDATE/DELETE/DROP`, pas d'accès `FILE`, pas d'accès aux autres bases système ou métiers). En cas d'injection, l'attaquant ne peut ni modifier/supprimer des données, ni lire/écrire des fichiers sur le serveur (`LOAD_FILE` / `INTO OUTFILE`), ni pivoter vers d'autres bases.

---

### Activité 6. Injection fondée sur les erreurs

**Pratique dans `sqli-lab` (`scenarios/errors.php`) :**
1. Mode `vulnerable` :
   - `q='` → affiche l'exception `PDOException [42000]` avec la syntaxe SQL exacte, le fichier et la ligne.
   - `q=' AND EXTRACTVALUE(1, CONCAT(0x7e, DATABASE())) -- ` → révèle le nom de la base `sqli_lab` dans le message d'erreur XPATH !
2. Mode `secure` :
   - `q='` → aucun erreur, recherche littérale d'une apostrophe via `:q`.
   - En cas d'exception réelle, le client ne voit qu'un message générique et l'erreur détaillée est écrite dans le journal serveur (`Database::logServerError`).

#### Q19. Quelles informations peuvent révéler les erreurs ?
- Le type et la version du SGBD (MySQL, PostgreSQL, etc.).
- Des fragments de la requête SQL, les noms exacts de tables et de colonnes.
- Les chemins absolus des scripts PHP sur le serveur, noms de classes/fonctions.
- Dans les attaques *error-based* (`EXTRACTVALUE`, `UPDATEXML`), le résultat direct de sous-requêtes exfiltrées.

#### Q20. Pourquoi supprimer les messages visibles ne supprime-t-il pas la SQLi ?
Masquer les erreurs ne corrige **pas** la concaténation SQL sous-jacente : la requête reste tout aussi injectable, mais l'attaquant bascule simplement vers des techniques **aveugles** (*Blind booléenne* ou *Blind temporelle*) pour exploiter la même faille.

#### Q21. Différence entre message public et journal technique ?
- **Message public (côté client)** : générique, non technique, sans détail interne (ex. « Une erreur technique est survenue »), accompagné d'un code HTTP adapté.
- **Journal technique (côté serveur)** : détaillé (horodatage, scénario, message d'exception SQL, fichier/ligne, contexte), stocké de façon sécurisée côté serveur pour le diagnostic et la détection d'incidents par les administrateurs.

---

## PARTIE III — Techniques avancées et protections

### Activité 7. Blind SQLi booléenne

**Pratique dans `sqli-lab` (`scenarios/blind_boolean.php`) :**
1. Mode `vulnerable` :
   - `id=1 AND 1=1` → **« Produit trouvé »**.
   - `id=1 AND 1=2` → **« Produit introuvable »**.
   - `id=1 AND SUBSTRING((SELECT username FROM users WHERE id=1),1,1)='a'` → **« Produit trouvé »** (confirme que la 1re lettre est `'a'`), alors que `'z'` donne **« Produit introuvable »**.
2. Mode `secure` : toutes ces entrées sont rejetées en HTTP 400 (ou traitées comme entier strict).

#### Q22. Pourquoi dit-on injection aveugle ?
Parce que l'application n'affiche **ni les données extraites** (pas de tableau de résultats), **ni les messages d'erreur SQL**. L'attaquant ne voit pas directement la sortie de sa requête et doit déduire l'information indirectement via un canal auxiliaire (comportement booléen ou temps de réponse).

#### Q23. Comment un simple oui/non révèle-t-il une information ?
L'application agit comme un **oracle binaire** (1 bit d'information par requête). En posant des questions booléennes successives via `SUBSTRING()`, `ASCII()` ou une recherche dichotomique (ex. « le 1er caractère du mot de passe est-il `'a'` ? »), un attaquant reconstruit une chaîne complète caractère par caractère en quelques dizaines de requêtes.

#### Q24. Une page sans erreurs visibles est-elle nécessairement sûre ?
**Non.** L'absence d'erreur visible empêche uniquement l'exploitation *error-based*, mais si les entrées sont concaténées dans le SQL, la page reste vulnérable aux injections *Blind* booléennes ou temporelles.

---

### Activité 8. Blind SQLi temporelle

**Pratique dans `sqli-lab` (`scenarios/blind_time.php`) :**
1. Mode `vulnerable` :
   - `id=1` → réponse « Requête traitée » en ~1–5 ms.
   - `id=1 AND SLEEP(1)` → réponse « Requête traitée » en **~1000+ ms**.
   - `id=1 AND IF(SUBSTRING((SELECT username FROM users WHERE id=1),1,1)='a', SLEEP(1), 0)` → ~1000+ ms (vrai) vs ~2 ms (faux avec `'z'`).
2. Mode `secure` : `1 AND SLEEP(1)` est rejeté immédiatement (HTTP 400, ~1 ms).

#### Q25. Comment un délai peut-il révéler une condition ?
Lorsque la réponse HTTP est totalement uniforme (même texte, même code 200), l'attaquant injecte une instruction conditionnelle `IF(condition, SLEEP(1), 0)`. Si la condition est vraie, MySQL met en pause l'exécution pendant 1 seconde ; la mesure du temps de réponse côté client révèle alors la véracité de la condition.

#### Q26. Pourquoi répéter les mesures ?
Sur un réseau ou un serveur partagé, une latence ponctuelle (jitter réseau, garbage collector, charge CPU) peut créer un faux positif. Répéter la mesure plusieurs fois (ou utiliser un seuil nettement supérieur à la latence moyenne) permet de confirmer statistiquement que le retard provient bien de `SLEEP()`.

#### Q27. Quelles autres causes peuvent expliquer les variations de durée ?
Charge CPU/mémoire du serveur web ou MySQL, congestion réseau, verrous sur les tables, mise en cache des requêtes/données (buffer pool), ou latence d'établissement de connexion.

---

### Activité 9. Injection dans `ORDER BY`

**Pratique dans `sqli-lab` (`scenarios/order_by.php`) :**
1. Mode `vulnerable` :
   - `sort=price&dir=DESC` → tri légitime.
   - `sort=(CASE WHEN (SELECT 1=1) THEN price ELSE name END)` → modifie dynamiquement l'ordre des lignes selon une condition SQL arbitraire.
2. Mode `secure` :
   - Seules les clés de `$allowedColumns` (`id`, `name`, `price`) et `$allowedDirections` (`ASC`, `DESC`) sont acceptées ; toute autre entrée bascule sur `name ASC`.

#### Q28. Pourquoi PDO ne peut-il lier directement un identifiant SQL ?
Dans le protocole MySQL et PDO, les marqueurs préparés (`:param` ou `?`) représentent exclusivement des **valeurs littérales** (chaînes, nombres, booléens). Si l'on liait `'price'` dans `ORDER BY :sort`, MySQL l'interpréterait comme `ORDER BY 'price'` (une constante chaîne identique pour toutes les lignes), et non comme la colonne `price`.

#### Q29. Qu'est-ce qu'une liste blanche ?
Une **liste blanche (allowlist)** est un mécanisme de sécurité qui définit explicitement l'ensemble fini des valeurs autorisées et **rejette ou remplace tout le reste** par défaut. Contrairement à une liste noire (qui tente d'interdire des mots-clés comme `UNION` ou `SLEEP` et peut toujours être contournée), une liste blanche est complète et prévisible.

#### Q30. Comment sécuriser le choix entre `ASC` et `DESC` ?
En normalisant la casse (`strtoupper`) et en vérifiant l'appartenance stricte à une liste blanche de deux valeurs :
```php
$allowedDirections = ['ASC' => 'ASC', 'DESC' => 'DESC'];
$safeDir = $allowedDirections[strtoupper($rawDir)] ?? 'ASC';
```
Ainsi, seules les chaînes littérales codées en dur `'ASC'` ou `'DESC'` peuvent être insérées dans la requête SQL.

---

## PARTIE IV — Architecture et matrice de validation de `sqli-lab`

Le laboratoire implémenté dans `tp3-solution/sqli-lab/` respecte l'arborescence demandée :
- `Dockerfile` & `docker-compose.yml` : PHP 8.3 Apache + MySQL 8.0, port lié uniquement sur `127.0.0.1:8080`.
- `database/init.sql` : 4 tables fictives (`students`, `users`, `products`, `lab_secrets`) et compte `lab_user` limité à `SELECT`.
- `src/Database.php` & `src/ScenarioRunner.php` : connexion PDO, journalisation serveur, inspecteur SQL pédagogique et layout responsive (incluant `<meta name="author" content="SUEgRG9uZQ==">`).
- `public/scenarios/*.php` : les 7 scénarios complets avec bascule **Vulnérable / Corrigé** et boutons de payloads rapides.

---

## PARTIE V — Restitution, expérimentation et questions de synthèse

### Protocole d'expérimentation reproductible (Matrice de validation)

| Scénario | Entrée testée | Attendu vulnérable | Attendu corrigé |
|---|---|---|---|
| `numeric.php` | `id=1` | Étudiant #1 (Ahmed Benali) | Étudiant #1 (HTTP 200) |
| `numeric.php` | `id=1 OR 1=1` | Tous les étudiants retournés | HTTP 400 — Identifiant invalide |
| `numeric.php` | `id=abc` | Erreur SQL PDO | HTTP 400 — Identifiant invalide |
| `auth.php` | `' OR '1'='1' -- ` + `x` | Connexion réussie en tant que `admin` | Accès refusé (donnée littérale) |
| `union.php` | `-1 UNION SELECT 101, 'Produit fictif', 99.99` | Ligne fictive ajoutée au tableau | HTTP 400 — Catégorie invalide |
| `errors.php` | `q='` | `PDOException` détaillée exposée | Aucune erreur, recherche littérale |
| `blind_boolean.php` | `1 AND 1=1` vs `1 AND 1=2` | « Produit trouvé » vs « Produit introuvable » | HTTP 400 dans les deux cas |
| `blind_time.php` | `1 AND SLEEP(1)` | Réponse retardée d'environ +1000 ms | HTTP 400 immédiat (~1 ms) |
| `order_by.php` | `sort=(CASE WHEN ... END)` | Ordre modifié par condition SQL | Tri forcé sur `name ASC` |

---

### Questions de synthèse (Q31–Q36)

#### Q31. Quelle est la cause commune aux injections SQL étudiées ?
La cause commune est **l'assemblage dynamique de requêtes SQL par concaténation de données non fiables**, ce qui brise la séparation entre **code (syntaxe SQL)** et **données (valeurs)**. L'entrée utilisateur est alors interprétée par le parseur SQL comme des instructions ou opérateurs.

#### Q32. Une application sans message d'erreur peut-elle rester vulnérable ?
**Oui.** L'absence de message d'erreur n'empêche ni les injections par `UNION`, ni le contournement d'authentification, ni surtout les injections **aveugles** (booléennes ou temporelles), qui exploitent respectivement des différences de comportement logique ou de temps d'exécution.

#### Q33. Différencier validation, requêtes préparées, contrôle d'accès et moindre privilège.
- **Validation des entrées** : vérifier en amont que la donnée respecte le type, le format et le domaine métier attendus (ex. entier positif, email valide).
- **Requêtes préparées** : garantir structurellement que toute donnée liée reste une valeur scalaire et ne modifie jamais la grammaire SQL.
- **Contrôle d'accès** : vérifier côté serveur qu'un utilisateur authentifié a le droit d'accéder à la ressource ou à l'action demandée (autorisation).
- **Moindre privilège** : restreindre les droits du compte SGBD utilisé par l'application au strict nécessaire (ex. `SELECT` sur une seule base, aucun droit `DROP`, `FILE` ou `SUPER`) afin de limiter l'impact en cas de compromission.

#### Q34. Quelles limites les requêtes préparées présentent-elles pour les éléments SQL structurels ?
Les requêtes préparées ne peuvent paramétrer que des **valeurs littérales**. Elles ne peuvent pas lier des identifiants SQL (noms de tables, noms de colonnes), des mots-clés (`ASC`, `DESC`), ni des fragments de syntaxe (`IN (...)` dynamique sans générer un marqueur par élément). Pour ces éléments structurels, il faut recourir à une **liste blanche stricte** côté serveur.

#### Q35. Comment démontrer expérimentalement qu'une vulnérabilité est corrigée ?
En appliquant une **matrice de tests avant/après** reproductible :
1. Vérifier que les **cas nominaux** (entrées valides) produisent exactement le même résultat fonctionnel.
2. Rejouer les **payloads d'exploitation** (tautologies `OR 1=1`, `' OR '1'='1' -- `, `UNION`, apostrophe `'`, `SLEEP(1)`, `ORDER BY` arbitraire) et vérifier qu'ils sont soit **rejetés** (HTTP 400), soit **neutralisés comme données littérales** (aucun élargissement de résultat, aucune erreur SQL exposée, aucun délai induit).

#### Q36. Quelles précautions sont nécessaires pour distribuer un laboratoire vulnérable ?
- **Isolation réseau** : liaison exclusive sur `127.0.0.1` (boucle locale), jamais exposé sur Internet ni sur un réseau de production.
- **Données 100 % fictives** : aucune donnée personnelle réelle ni vrai mot de passe.
- **Moindre privilège SGBD** : compte MySQL dédié et restreint à la base du laboratoire (`SELECT` uniquement si possible).
- **Reproductibilité et réinitialisation** : conteneurisation Docker avec script `init.sql` permettant de repartir d'un état propre (`docker-compose down -v`).
- **Avertissement explicite** : mention claire dans le `README.md` et l'interface que le code vulnérable est strictement réservé à l'apprentissage.
