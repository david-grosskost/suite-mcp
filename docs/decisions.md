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
| Un jeton illisible (`APP_KEY` changée) compte comme absent | la personne se reconnecte, au lieu d'une erreur 500 sans fin | le chiffrement de Laravel tel quel |
| Clients enregistrés par Claude jamais purgés | en supprimer un encore utilisé couperait quelqu'un ; ils ne donnent aucun accès seuls | une purge par âge |
| Une seule connexion en cours par navigateur | simple ; deux onglets : le dernier ouvert gagne | une liste de demandes |

## Outils de lecture

| Choisi | Pourquoi | Écarté |
|---|---|---|
| Un module doit être visible dans SuiteCRM **et** absent de la liste refusée, liens compris | un administrateur connecté ne doit pas ouvrir les comptes ni les réglages à Claude | se fier aux seuls droits |
| Le module visé par un lien est contrôlé sur les fiches reçues | SuiteCRM ne dit pas où mène un lien | une liste de liens par module |
| Les champs au nom de secret n'existent pas pour les outils (ni lecture, ni filtre) | filtrer sur un champ caché permet de le deviner | les masquer à l'affichage seulement |
| Filtre refusé dès que `email1` ou `email2` apparaît, valeur comprise | SuiteCRM cherche ce mot dans toute la condition, puis oublie les restrictions | refuser le champ seulement |
| `has_more` par une demande de la fiche suivante | le nombre de pages de SuiteCRM compte des fiches cachées | transmettre ce nombre |
| Pour un lien, `has_more` vient du nombre de pages | SuiteCRM écarte les fiches cachées après coup : une page peut être incomplète | parcourir toutes les pages |
| Une heure sans décalage est refusée | on ne pourrait pas savoir laquelle c'est | supposer Paris ou UTC |
| Argument inconnu refusé | une faute de frappe ignorée donnerait une réponse fausse | l'ignorer |
| Modules et champs en cache 5 minutes, par personne | ils dépendent des droits ; un changement de rôle se voit vite | un cache commun |
| Un nom ou un numéro se cherche dans tous les modules à la fois | une seule demande, moins de doublons | une recherche par module |
| `SUITECRM_DENIED_MODULES` s'ajoute à la liste du code, sans pouvoir la raccourcir | fermer un module pour un client sans toucher au code, ni rouvrir les réglages par erreur | remplacer la liste |

## Outils d'écriture

| Choisi | Pourquoi | Écarté |
|---|---|---|
| Aperçu, puis même appel avec un jeton lié à la personne, à l'outil, au contenu exact et à l'état de la fiche | ce qui est écrit est ce qui a été montré | un simple « confirmé : oui » |
| Le jeton est brûlé même s'il ne correspond pas | pas de second essai avec un autre contenu | le garder valable |
| Seules des empreintes sont gardées en cache | aucune fiche du CRM dans notre base | garder l'aperçu |
| Toute la fiche est comparée, pas seulement sa date de modification | SuiteCRM ne donne cette date qu'à la minute | la date seule |
| Fiche relue après l'écriture | SuiteCRM répond oui même quand il a changé ou ignoré une valeur (il retire les scripts, par exemple) | se fier à sa réponse |
| Fiche créée attribuée à la personne par défaut | limitée à ses propres fiches, elle ne pourrait pas la relire | la laisser sans responsable |
| Champs obligatoires contrôlés ici | l'API de SuiteCRM accepte une fiche incomplète | laisser faire |
| Valeur de liste jamais vue : avertissement, pas refus | l'API ne donne pas les valeurs possibles | refuser |
| Un lien dont on ne sait pas où il mène est refusé | SuiteCRM écrirait un lien faux sans rien dire | essayer |
| La personne est ajoutée aux participants de l'appel ou du rendez-vous qu'elle crée : seul lien vers un utilisateur, toujours vers elle-même | le calendrier de SuiteCRM montre les participants, pas le responsable | ouvrir les liens vers les utilisateurs |
| Pour un utilisateur ordinaire, c'est l'extension `upstream-fixes` qui l'ajoute, dans SuiteCRM | l'API le lui interdit ; l'extension est déjà sur toutes les instances et fait ce que fait le formulaire | des paramètres cachés de l'API (`relate_to`) : ce serait contourner un contrôle |
| Texte long : ajout à la suite (`append`), et avertissement avant un remplacement | un texte lu coupé pourrait perdre sa fin | refuser tout remplacement |
| Ni suppression, ni déliage, ni fichier joint | une erreur de l'IA doit rester réparable | les proposer avec confirmation |

## Outillage

| Choisi | Pourquoi | Écarté |
|---|---|---|
| L'inspecteur MCP dans un conteneur hors du réseau `proxy`, port ouvert sur `127.0.0.1` seulement | il peut lancer des programmes : personne d'autre ne doit l'atteindre | l'installer sur le poste ; le mettre derrière Traefik |
| L'autorité de mkcert donnée à l'inspecteur | la vérification TLS reste active | la désactiver en local |
| Tests lancés à quatre en même temps | deux à trois fois plus court | un par un |
| Aucune sauvegarde | tout se recrée en se reconnectant | sauvegarder des jetons |
