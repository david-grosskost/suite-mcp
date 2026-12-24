# Brancher Claude

Chacun se branche avec son propre compte SuiteCRM. Adresse à donner à Claude : celle de l'installation,
suivie de `/mcp`, par exemple `https://mcp-cyclo-simon.david-grosskost.fr/mcp`.

> L'application Claude (web, bureau, téléphone) joint ce service **depuis Internet**. Une adresse
> `*.dev.localhost` ne s'essaie donc qu'avec Claude Code ou l'inspecteur.

## Avant : se connecter une fois à SuiteCRM

À sa toute première connexion, SuiteCRM demande le fuseau horaire, puis ouvre l'accueil : la demande de
Claude est perdue. Une personne qui n'est jamais entrée dans SuiteCRM le fait donc d'abord,
normalement, puis branche Claude.

## L'application Claude

1. **Réglages** → **Connecteurs** → **Ajouter un connecteur personnalisé**. Avec une offre d'équipe, c'est
   un propriétaire de l'organisation qui l'ajoute ; chacun clique ensuite sur « Connecter ».
2. Coller l'adresse. Laisser vides les réglages avancés (identifiant et secret OAuth).
3. Cliquer sur **Connecter**. Trois pages se suivent :
   1. SuiteCRM demande de se connecter, si ce n'est pas déjà fait ;
   2. SuiteCRM demande d'autoriser `suite-mcp` : **Autoriser** ;
   3. suite-mcp montre ce que Claude pourra faire : **Accepter**.

Essayer ensuite : « Qui suis-je dans SuiteCRM ? ».

## Claude Code

```bash
claude mcp add --transport http suitecrm https://mcp-cyclo-simon.david-grosskost.fr/mcp
```

Puis, dans Claude Code, `/mcp` → `suitecrm` → *Authenticate*.

### Sur l'installation locale, sous Windows

Deux réglages en plus, car Claude Code n'est pas un navigateur :

1. Windows ne connaît pas les adresses `*.dev.localhost`. Ouvrir le Bloc-notes **en administrateur**,
   puis le fichier `C:\Windows\System32\drivers\etc\hosts`, et ajouter :

   ```text
   127.0.0.1 suite-mcp.dev.localhost
   ```

2. Claude Code ne connaît pas l'autorité de mkcert. Dans PowerShell :

   ```powershell
   cd F:\projects\suite-mcp
   $env:NODE_EXTRA_CA_CERTS = "$env:LOCALAPPDATA\mkcert\rootCA.pem"
   claude mcp add --transport http suitecrm-local https://suite-mcp.dev.localhost/mcp
   claude
   ```

   La variable ne vaut que pour cette fenêtre.

## L'inspecteur

Une page pour voir les outils et les appeler à la main, en local seulement, sans rien régler :

```bash
cd /f/projects/suite-mcp
make mcp@inspector
```

Ouvrir http://localhost:6274 et activer le serveur. `Ctrl+C` pour arrêter.

## Se déconnecter

- **Couper l'accès de Claude** : ouvrir l'adresse sans `/mcp`, se connecter, **Déconnecter Claude de
  SuiteCRM**. L'accès est supprimé tout de suite, sur tous les appareils.
- Retirer le connecteur dans Claude ne suffit pas : l'accès donné reste valable jusqu'à 30 jours.
- **Quelqu'un quitte l'entreprise** : passer son compte SuiteCRM en « Inactif ». Son accès est coupé au
  prochain appel.

Sans aucun usage pendant 30 jours, il faut se reconnecter.

## Dépannage

| Ce qu'on voit | Quoi faire |
|---|---|
| Après la connexion, SuiteCRM ouvre son accueil | première connexion de la personne : recommencer depuis Claude |
| « Connexion à recommencer » | la demande a expiré, ou deux onglets étaient ouverts : **Réessayer** |
| « SuiteCRM a refusé la connexion » | se connecter à SuiteCRM, puis **Réessayer** ; sinon `make crm@check` |
| « Service mal réglé » | `make crm@check` dit quoi corriger |
| Claude redemande de se connecter | normal si le compte est inactif, si l'accès a été coupé ou après 30 jours sans usage |
| Connecté avec le mauvais compte | se déconnecter de SuiteCRM **et** de suite-mcp (bouton ci-dessus), puis recommencer |
| Claude ne voit pas une fiche | la personne la voit-elle dans SuiteCRM ? Le module est-il dans [les modules refusés](securite.md) ? |
| Un changement de rôle ne se voit pas | attendre 5 minutes |
| Les outils d'écriture manquent | `SUITECRM_WRITES_ENABLED=true` dans le `.env`, `make app@start`, puis reconnecter le connecteur dans Claude |
| Erreur 403 avant toute page | le pare-feu : `make waf@…` dans [reverse-proxy](https://github.com/david-grosskost/reverse-proxy/blob/main/docs/waf.md) |
| Erreur 429 | trop d'appels en une minute : attendre, ou monter `MCP_RATE_LIMIT` |
