# suite-mcp

Donne à Claude un accès à **un** SuiteCRM 8, avec les droits de la personne connectée. « Qui est ce
contact ? », « Fais le point sur ce compte », « Note cet appel » : Claude cherche et lit dans le CRM, et
y écrit après un aperçu accepté, si on l'y autorise.

- Un client = une installation, un `.env`, une adresse (`https://mcp-<client>.david-grosskost.fr`).
- Rien à ajouter dans SuiteCRM, sauf un client OAuth.
- Aucun mot de passe ne passe par ici, et Claude ne peut rien supprimer.

## Démarrer en local

Il faut Docker, Git, make, et deux projets voisins démarrés :
[reverse-proxy](https://github.com/david-grosskost/reverse-proxy) et
[suitecrm-core](https://github.com/david-grosskost/suitecrm-core).

```bash
cd /f/projects/reverse-proxy && make app@start
cd /f/projects/suitecrm-core && make app@start
cd /f/projects/suite-mcp && make app@install
```

Puis :

1. préparer SuiteCRM et remplir le `.env` : [docs/suitecrm.md](docs/suitecrm.md) ;
2. contrôler : `make crm@check` ;
3. essayer les outils à la main, dans une page : `make mcp@inspector`.

L'application est sur https://suite-mcp.dev.localhost.

## Documentation

| | |
|---|---|
| [suitecrm.md](docs/suitecrm.md) | préparer un SuiteCRM : clés d'API, client OAuth |
| [connexion.md](docs/connexion.md) | brancher Claude, se déconnecter, dépannage |
| [outils.md](docs/outils.md) | ce que Claude peut faire, et les limites connues |
| [production.md](docs/production.md) | installer pour un client, mettre à jour, retirer |
| [securite.md](docs/securite.md) | qui voit quoi, où sont les secrets, ce qui est journalisé |
| [decisions.md](docs/decisions.md) | les choix et leurs raisons |

## Commandes

`make` seul les liste toutes.

| Commande | Pour |
|---|---|
| `make app@install` | installer ; peut être relancée |
| `make app@start`, `app@stop`, `app@restart`, `app@status` | les conteneurs |
| `make app@logs` | suivre les journaux des conteneurs |
| `make app@update` | après un `git pull` |
| `make app@artisan ARGS="route:list"` | une commande artisan |
| `make db@fresh` | vider la base : chacun devra se reconnecter |
| `make crm@check` | dire ce qui manque du côté de SuiteCRM |
| `make mcp@inspector` | appeler les outils à la main, en local |
| `make quality@lint`, `quality@stan`, `quality@fix` | style, analyse, corrections |
| `make test@unit` | les tests, sans aucun appel réel à SuiteCRM |
| `make security@deps`, `security@image` | failles des dépendances et de l'image |

## Organisation

| Dossier | Contenu |
|---|---|
| `app/Mcp/` | le serveur, les outils et les demandes prêtes, tels que Claude les voit |
| `app/Actions/` | une classe par opération |
| `app/Http/Integrations/SuiteCrm/` | les appels à l'API de SuiteCRM |
| `app/Support/` | les règles communes : modules refusés, mise en forme, confirmations, journal |
| `config/suitecrm.php` | les réglages, dont la liste des modules refusés |
| `lang/fr/` | tous les textes |
| `.make/`, `.docker/`, `compose*.yaml` | les commandes et les conteneurs |

Toute modification passe par une pull request. Les règles du projet sont dans [CLAUDE.md](CLAUDE.md).
