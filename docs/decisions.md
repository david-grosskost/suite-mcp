# Décisions

Chaque choix : ce qui est retenu, pourquoi, ce qui est écarté.

## Socle

| Choisi | Pourquoi | Écarté |
|---|---|---|
| Un déploiement par SuiteCRM, tout dans le `.env` | simple à comprendre, une panne ne touche qu'un client | une application pour tous les clients, un écran d'administration |
| SQLite dans un volume | des personnes et des jetons seulement : perdu, chacun se reconnecte | MariaDB, un conteneur de plus par client |
| `APP_SLUG` nomme le projet, l'image, les conteneurs, le volume et le routeur Traefik | deux instances d'un serveur ne partagent rien | un nom en dur, comme dans suite-manager |
| Base et clés préparées à chaque démarrage du conteneur `app` (`data:prepare`) | une mise à jour applique seule ses migrations ; le `scheduler` attend `app` | une étape à part, qu'on peut oublier |
| Données dans `/var/lib/suite-mcp` | `/data` sert déjà à Caddy dans l'image FrankenPHP | `storage/`, mêlé au code |
| Flux « appareil » de Passport coupé | Claude ne s'en sert pas : une porte de moins | le réglage par défaut |

## Client SuiteCRM

| Choisi | Pourquoi | Écarté |
|---|---|---|
| Les erreurs de SuiteCRM deviennent des exceptions sans leur texte | ce texte contient des valeurs, des chemins, parfois du SQL | montrer ou journaliser la réponse |
| Lecture : un nouvel essai ; écriture : jamais | une écriture sans réponse a peut-être eu lieu : on demande de vérifier la fiche | réessayer toujours |
| Heures lues comme de l'UTC, sans tenir compte du décalage affiché | SuiteCRM écrit l'heure UTC et y colle un faux `+01:00` | faire confiance au décalage |
| Entités HTML décodées à la lecture | SuiteCRM renvoie `L&#039;Atelier` | rendre le texte brut |

## Authentification

| Choisi | Pourquoi | Écarté |
|---|---|---|
| Le jeton SuiteCRM est contrôlé et rafraîchi avant d'entrer dans `/mcp` | seul un 401 fait proposer à Claude de se reconnecter ; un outil ne peut renvoyer qu'une erreur | rafraîchir dans l'outil seulement |
| Un verrou par personne pendant le rafraîchissement, puis relecture de la base | le jeton de rafraîchissement ne sert qu'une fois : deux appels ensemble déconnecteraient la personne | aucun verrou |
| Refus de SuiteCRM : jetons effacés, accès de Claude révoqué | une personne désactivée dans SuiteCRM perd l'accès tout de suite | attendre la fin des jetons |
| SuiteCRM en panne, ou secret du client faux : personne n'est déconnecté | ce n'est pas la faute de la personne | tout traiter comme un refus |
| Clients enregistrés par Claude jamais purgés | en supprimer un encore utilisé couperait quelqu'un ; ils ne donnent aucun accès seuls | une purge par âge |
| Une seule connexion en cours par navigateur | simple ; deux onglets : le dernier ouvert gagne | une liste de demandes |
