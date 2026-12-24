# Préparer un SuiteCRM

À faire une fois par SuiteCRM : créer les clés de son API, puis un client OAuth. Aucune extension n'est
nécessaire, sauf pour le calendrier (partie 5). Il faut un SuiteCRM 8 et un compte administrateur.

Les exemples sont ceux du local. Pour un client, remplacer `suitecrm-core-app` par le conteneur de son
SuiteCRM (`cyclo-simon-app`) et lancer la commande sur le serveur où il tourne.

## 1. Les clés de l'API

SuiteCRM signe ses jetons avec deux clés qu'il ne fournit pas. Cette commande les crée **si elles
manquent** ; on peut la relancer sans risque.

```bash
docker exec suitecrm-core-app sh -c 'cd /var/www/html/public/legacy/Api/V8/OAuth2 && { [ -f private.key ] || { openssl genrsa -out private.key 2048 && openssl rsa -in private.key -pubout -out public.key && chown www-data: private.key public.key && chmod 600 private.key public.key; }; } && ls -l *.key'
```

Résultat attendu : deux fichiers `-rw------- … www-data`. Ils sont dans le volume de SuiteCRM. Les
remplacer déconnecte tous ceux qui passent par l'API.

## 2. Le client OAuth

Dans SuiteCRM, en administrateur :

1. **Administration** → **Jetons et Clients OAuth2**.
2. Menu du module → **Nouvelle autorisation du client** (en anglais : *New Authorization Code Client*).
   Les autres types ne conviennent pas.
3. Remplir :

   | Champ | Valeur |
   |---|---|
   | Nom | `suite-mcp` : chacun le verra au moment d'accepter |
   | Confidentiel (c'est le secret) | une longue valeur au hasard, voir plus bas |
   | Est confidentiel | **coché** |
   | URL de redirection | `https://suite-mcp.dev.localhost/suitecrm/callback` ; pour un client `https://mcp-cyclo-simon.david-grosskost.fr/suitecrm/callback` |
   | Durée | celle du jeton d'accès ; garder la valeur proposée |

4. Enregistrer, puis copier l'**identifiant** du client : c'est la fin de l'adresse de sa fiche
   (`record=…`).

Pour créer un secret :

```bash
openssl rand -hex 32
```

Garder ce secret le temps de le coller à l'étape suivante : SuiteCRM ne l'affichera plus. L'adresse de
retour doit être exacte, au caractère près.

## 3. Le `.env` de suite-mcp

```bash
cd /f/projects/suite-mcp
nano .env
```

| Ligne | Valeur |
|---|---|
| `SUITECRM_URL` | l'adresse publique de SuiteCRM, sans chemin |
| `SUITECRM_INTERNAL_URL` | en local `http://suitecrm-core-app` ; pour un client, **vide** |
| `SUITECRM_CLIENT_ID` | l'identifiant du client OAuth |
| `SUITECRM_CLIENT_SECRET` | le secret |
| `SUITECRM_WRITES_ENABLED` | `false` : Claude lit seulement. `true` : il peut aussi créer et modifier, après un aperçu |

Pourquoi deux adresses en local : vu d'un conteneur, `suitecrm-core.dev.localhost` désigne le conteneur
lui-même. Le navigateur se sert de la première, le serveur de la seconde.

## 4. Contrôler

```bash
cd /f/projects/suite-mcp
make app@start      # prend en compte le .env
make crm@check
```

La commande vérifie que l'instance répond, que les clés sont là et que le client OAuth est accepté. Sinon
elle dit quoi corriger. Elle n'affiche aucun secret.

Après une mise à jour de SuiteCRM, relancer `make crm@check`.

## 5. Le calendrier

Le calendrier de SuiteCRM montre les **participants** d'un appel ou d'une réunion, pas son responsable. Son
API n'ajoute pas l'auteur et ne laisse que les administrateurs le faire. L'extension
[Correctifs de SuiteCRM](https://github.com/david-grosskost/suitecrm-ext-upstream-fixes) (`upstream-fixes`),
installée d'office sur nos instances, règle cela **à partir de la version 0.2.3**.

Sans elle, tout fonctionne, mais ce que Claude crée pour un utilisateur ordinaire manque dans son calendrier ;
Claude le lui dit.
