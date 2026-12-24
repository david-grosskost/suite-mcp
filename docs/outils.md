# Les outils

On parle normalement à Claude : il choisit les outils. Cette page dit ce qui existe et ce qui ne marche
pas.

## Lire

| Outil | Rôle | Exemple de demande |
|---|---|---|
| `suitecrm-whoami` | la personne connectée, l'instance, écriture permise ou non | « Avec quel compte es-tu connecté à SuiteCRM ? » |
| `suitecrm-list-modules` | les modules visibles et les droits dessus | « À quoi as-tu accès dans le CRM ? » |
| `suitecrm-describe-module` | les champs d'un module et ses liens | « Quels champs a une opportunité ? » |
| `suitecrm-list-field-values` | les valeurs en usage d'une liste déroulante | « Quelles étapes de vente utilise-t-on ? » |
| `suitecrm-search-records` | chercher par champs, trier, choisir les colonnes | « Mes opportunités de plus de 10 000 € à conclure ce mois-ci » |
| `suitecrm-find-by-name-or-phone` | retrouver une personne ou une entreprise, dans tous les modules à la fois | « Retrouve Léa Martin », « Qui a le 06 12 34 56 78 ? » |
| `suitecrm-find-by-email` | retrouver une fiche par son adresse exacte | « Qui est lea@exemple.fr ? » |
| `suitecrm-get-record` | lire une fiche | « Montre-moi la fiche de l'Atelier du Port » |
| `suitecrm-get-related-records` | les fiches liées à une autre | « Quels sont les contacts de ce compte ? » |
| `suitecrm-get-record-activities` | appels, réunions, tâches et notes, du plus récent au plus ancien | « Que s'est-il passé avec ce client ? » |
| `suitecrm-compare-records` | les différences entre 2 à 5 fiches | « Ces deux comptes sont-ils des doublons ? » |

## Écrire

Présents seulement avec `SUITECRM_WRITES_ENABLED=true`.

| Outil | Rôle | Exemple de demande |
|---|---|---|
| `suitecrm-create-record` | créer une fiche | « Crée un prospect : Léa Martin, lea@exemple.fr » |
| `suitecrm-update-record` | modifier une fiche, ou ajouter à la suite d'un texte | « Passe cette opportunité à 12 000 € », « Ajoute à la description : … » |
| `suitecrm-link-records` | relier deux fiches | « Ajoute Léa aux contacts de l'opportunité » |
| `suitecrm-log-call` | noter un appel passé | « J'ai eu Léa 15 minutes ce matin, note-le » |
| `suitecrm-create-meeting` | créer un rendez-vous | « Rendez-vous avec Léa le 14 février à 16 h, une heure » |
| `suitecrm-create-task` | créer une tâche | « Rappelle-moi de la relancer mardi » |
| `suitecrm-create-note` | créer une note | « Ajoute ce compte rendu au dossier » |

Toujours en deux temps : Claude montre un aperçu (valeurs avant et après), puis n'écrit qu'avec votre
accord. L'aperçu vaut 10 minutes et une seule écriture. Si la fiche a changé entre-temps, l'écriture est
refusée et il faut un nouvel aperçu. Après l'écriture, la fiche est relue et toute valeur que SuiteCRM n'a
pas gardée est signalée.

Il n'existe **aucun outil** pour supprimer, délier ou écrire sur plusieurs fiches à la fois.

## Demandes prêtes

Dans le menu de Claude, sous le nom du connecteur :

- **Préparer un rendez-vous** : tout ce que le CRM sait d'une personne ou d'une entreprise ;
- **Faire le point sur un compte** ;
- **Mes affaires en cours**, avec celles à relancer.

## Limites connues

| Limite | Pourquoi |
|---|---|
| Ni total, ni nombre de pages : seulement « il y en a d'autres » | SuiteCRM compte aussi les fiches que la personne ne peut pas voir |
| 20 fiches par page, 50 au plus | rester lisible, et ne pas aspirer le CRM |
| Textes coupés à 1 000 caractères dans une liste, 8 000 sur une fiche ; la coupure est signalée | idem |
| Conditions reliées par « toutes » ou « au moins une », sans mélange | l'API de SuiteCRM ne sait pas faire plus |
| Pas de filtre sur l'adresse e-mail dans une recherche | SuiteCRM oublierait alors les restrictions de droits ; `suitecrm-find-by-email` relit chaque fiche |
| La liste des valeurs d'un champ peut être incomplète | l'API ne la donne pas : elle est déduite des 200 fiches récentes visibles |
| Une valeur jamais vue déclenche un avertissement, pas un refus | même raison : lire l'aperçu avant d'accepter |
| Les activités d'un compte ne comprennent pas celles de ses contacts | ce sont celles de la fiche elle-même |
| Relier un contact à un compte remplace son compte actuel | un contact n'a qu'un compte dans SuiteCRM |
| Un rendez-vous ou un appel créé par Claude peut manquer dans le calendrier SuiteCRM | il faut l'extension « Correctifs de SuiteCRM » à jour ([docs/suitecrm.md](suitecrm.md#5-le-calendrier)) ; sinon, Claude le signale |
| Un texte long peut être lu coupé, puis remplacé en entier | l'aperçu avertit ; demander d'« ajouter à la suite » garde l'ancien texte |
| Un rendez-vous n'envoie aucune invitation | hors de cette version |
| Ni pièce jointe, ni envoi d'e-mail | hors de cette version |
| Les heures sont précises à la minute | c'est ce que donne SuiteCRM |

## Ajouter un outil

La marche à suivre, avec les tests et les règles de sécurité, est dans
[.ai/skills/mcp-tools/SKILL.md](../.ai/skills/mcp-tools/SKILL.md).
