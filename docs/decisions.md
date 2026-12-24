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
