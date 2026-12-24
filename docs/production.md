# Mise en production

Une installation par client, dans `/srv/suite-mcp/<client>`, sur le VPS OVH. Exemple suivi ici :
**Cyclo Simon**.

| | |
|---|---|
| Son SuiteCRM | `https://cyclo-simon.david-grosskost.fr` |
| Son MCP | `https://mcp-cyclo-simon.david-grosskost.fr` |
| Dossier | `/srv/suite-mcp/cyclo-simon` |
| Conteneurs | `mcp-cyclo-simon-app`, `mcp-cyclo-simon-scheduler` |

**Pas d'entrée DNS à créer** : le DNS générique `*.david-grosskost.fr` mène au VPS OVH. Le MCP d'un client
s'y installe donc tel quel, même si son SuiteCRM est sur l'autre serveur. L'adresse n'a qu'un niveau sous
le domaine : `mcp-cyclo-simon.…`, jamais `mcp.cyclo-simon.…`, que le certificat ne couvre pas.

## Installer

Avant : le [reverse-proxy](https://github.com/david-grosskost/reverse-proxy/blob/main/docs/installation.md#serveur)
tourne sur le VPS.

1. **Installer**, sur le VPS :

   ```bash
   sudo mkdir -p /srv/suite-mcp/cyclo-simon && sudo chown "$USER": /srv/suite-mcp/cyclo-simon
   git clone https://github.com/david-grosskost/suite-mcp.git /srv/suite-mcp/cyclo-simon
   cd /srv/suite-mcp/cyclo-simon
   make app@install APP_ENV=production APP_SLUG=mcp-cyclo-simon \
     APP_HOST=mcp-cyclo-simon.david-grosskost.fr SUITECRM_URL=https://cyclo-simon.david-grosskost.fr
   ```

   La commande crée le `.env`, construit l'image et démarre les conteneurs, qui créent la base et les clés.
   On peut la relancer.

2. **Préparer SuiteCRM** : [clés d'API et client OAuth](suitecrm.md), avec l'adresse de retour
   `https://mcp-cyclo-simon.david-grosskost.fr/suitecrm/callback`.

3. **Remplir le `.env`**, puis contrôler :

   ```bash
   cd /srv/suite-mcp/cyclo-simon
   nano .env           # SUITECRM_CLIENT_ID et SUITECRM_CLIENT_SECRET
   make app@start      # recrée les conteneurs avec ces valeurs
   make crm@check
   ```

4. **[Brancher Claude](connexion.md)** avec `https://mcp-cyclo-simon.david-grosskost.fr/mcp`.

Commencer en lecture seule. Pour ouvrir l'écriture plus tard : `SUITECRM_WRITES_ENABLED=true` dans le
`.env`, puis `make app@start`.

## Mettre à jour

```bash
cd /srv/suite-mcp/cyclo-simon && git pull --ff-only && make app@update
```

L'image est reconstruite avec les mises à jour de sécurité de Debian, et la base est mise à jour au
démarrage. Le service est coupé quelques secondes ; personne n'est déconnecté.

Toutes les installations du serveur, l'une après l'autre :

```bash
for d in /srv/suite-mcp/*/; do (cd "$d" && git pull --ff-only && make app@update) || echo "ÉCHEC : $d"; done
```

Une version précise au lieu de `main` : `git checkout v0.1.0 && make app@update`. Revenir ensuite avec
`git checkout main`.

## Le fichier `.env`

Il contient les réglages et les secrets de ce client. Après chaque changement : `make app@start`. Chaque
ligne est expliquée dans `.env.example`.

| Ligne | À savoir |
|---|---|
| `APP_KEY` | chiffre les jetons SuiteCRM gardés en base. La changer oblige chacun à se reconnecter |
| `APP_SLUG` | unique sur le serveur. Le changer crée une nouvelle installation, avec une base vide |
| `SUITECRM_DENIED_MODULES` | modules fermés à Claude pour ce client, **entre guillemets** : `"AOS_Contracts, AOS_Invoices"`. Une espace sans guillemets arrête l'application |
| `MCP_REDIRECT_ORIGINS` | où un client MCP peut renvoyer après la connexion. N'ajouter que des adresses de confiance |
| `APP_MEMORY_LIMIT` | mémoire de l'application, 512 Mo par défaut |

## Sauvegarde

Aucune n'est nécessaire. La base ne contient que des personnes et des jetons : si elle est perdue, chacun
se reconnecte. Le secret du client OAuth peut être changé dans SuiteCRM.

## Retirer

1. Arrêter et effacer les conteneurs, la base et les clés. **Vérifier le dossier affiché avant de
   continuer** :

   ```bash
   cd /srv/suite-mcp/cyclo-simon && pwd && grep '^APP_SLUG=' .env
   docker compose -f compose.yaml -f compose.production.yaml down --volumes
   docker image rm mcp-cyclo-simon:production
   ```

2. Dans SuiteCRM, supprimer le client OAuth : les jetons déjà donnés ne servent plus.
3. Effacer le dossier :

   ```bash
   sudo rm -rf /srv/suite-mcp/cyclo-simon
   ```

4. Chacun retire le connecteur dans Claude.

## En cas de problème

```bash
cd /srv/suite-mcp/cyclo-simon
make app@status     # les conteneurs tournent-ils ?
make app@logs       # Ctrl+C pour quitter
make crm@check      # le lien avec SuiteCRM
```

Une ligne `MCP tool` par appel : la personne (son numéro), l'outil, la fiche, la durée et le résultat
([détail](securite.md#ce-qui-est-journalisé)).

| Résultat ou symptôme | Cause |
|---|---|
| `connection_lost` | SuiteCRM a refusé la personne : compte inactif, ou client OAuth supprimé |
| `unreachable` | SuiteCRM ne répond pas, ou pas assez vite (`SUITECRM_TIMEOUT`) |
| Erreur 404 de Traefik | l'application est arrêtée, ou `APP_HOST` est faux |
| Erreur 403 | le pare-feu, voir [reverse-proxy](https://github.com/david-grosskost/reverse-proxy/blob/main/docs/waf.md) |

**À surveiller : CrowdSec et les 401.** Un appel sans jeton valable reçoit un 401, c'est ainsi que Claude
sait qu'il faut se reconnecter. CrowdSec bannit une adresse qui en reçoit plusieurs de suite. Or
l'application Claude appelle depuis les serveurs d'Anthropic : en bannir un couperait plusieurs personnes.
Si Claude ne joint plus aucun client, regarder les bannissements sur le VPS :

```bash
docker exec reverse-proxy-crowdsec cscli decisions list
```
