<?php

return [

    // Messages read by the model, then by the person: short, useful, without
    // any value of the CRM nor technical detail.
    'errors' => [
        'unreachable' => 'SuiteCRM ne répond pas. Réessayer dans un instant.',
        'access_denied' => 'SuiteCRM refuse : cette personne n’a pas le droit de voir ou de modifier cette fiche ou ce module.',
        'record_not_found' => 'Fiche introuvable : identifiant inconnu, ou fiche supprimée.',
        'rejected' => 'SuiteCRM a refusé la demande. Vérifier les champs avec suitecrm-describe-module.',
        'connection_lost' => 'La connexion à SuiteCRM a expiré : se reconnecter depuis Claude.',
        'write_outcome_unknown' => 'SuiteCRM n’a pas répondu : l’écriture a peut-être eu lieu. Vérifier la fiche avant de recommencer.',
        'misconfigured' => 'suite-mcp est mal relié à SuiteCRM. Prévenir l’administrateur (make crm@check).',
        'internal' => 'Erreur interne de suite-mcp. Réessayer ; si elle revient, prévenir l’administrateur.',

        'unknown_argument' => 'Argument inconnu. Arguments acceptés : :known.',
        'module_refused' => 'Module refusé : :module n’est pas accessible par ce connecteur.',
        'unknown_module' => 'Module inconnu ou non accessible : :module. Voir suitecrm-list-modules.',
        'link_refused' => 'Lien refusé : :link mène à des données non accessibles par ce connecteur.',
        'unknown_link' => 'Lien inconnu : :link. Voir les liens dans suitecrm-describe-module.',
        'field_not_searchable' => 'Le champ :field ne peut servir ni à filtrer ni à trier : voir « searchable » dans suitecrm-describe-module.',
        'email_filter' => 'Pas de filtre sur une adresse e-mail ici : utiliser suitecrm-find-by-email.',
        'no_email' => 'Le module :module n’a pas d’adresse e-mail.',
        'invalid_operator' => 'Opérateur inconnu.',
        'invalid_value' => 'Valeur non valable pour :field (type :type). Date : 2026-01-31. Date et heure : 2026-01-31T14:00:00+01:00, décalage obligatoire.',
        'empty_pattern' => 'Le texte à chercher est vide.',
        'duplicate_condition' => 'Deux conditions du même type sur :field : une seule est possible. Faire deux recherches.',
        'not_a_list' => 'Le champ :field n’est pas une liste de valeurs.',

        'writes_disabled' => 'L’écriture est désactivée sur ce connecteur.',
        'confirmation_expired' => 'Jeton de confirmation inconnu, déjà utilisé ou expiré. Refaire un aperçu.',
        'confirmation_mismatch' => 'Le contenu n’est pas celui de l’aperçu : rien n’a été écrit. Refaire un aperçu.',
        'record_changed' => 'La fiche a changé depuis l’aperçu : rien n’a été écrit. Refaire un aperçu.',
        'nothing_to_change' => 'La fiche contient déjà ces valeurs : rien à modifier.',
        'field_protected' => 'Le champ :field est tenu par SuiteCRM : il ne peut pas être écrit.',
        'field_not_writable' => 'Le champ :field ne peut pas être écrit par ce connecteur. Pour une fiche liée, utiliser le champ qui finit par « _id ».',
        'field_required' => 'Le champ :field est obligatoire : il ne peut pas être vidé.',
        'fields_missing' => 'Champs obligatoires manquants : :fields.',
        'value_too_long' => 'Texte trop long pour :field : :max caractères au plus.',
        'parent_type_missing' => 'parent_id demande aussi parent_type, le module de la fiche.',
        'reference_not_found' => 'Fiche liée introuvable dans :module.',
        'link_mismatch' => 'Le lien :link ne mène pas au module :module.',

        'cannot_append' => 'Impossible d’ajouter à la fin de :field : seulement un texte non vide, dans un champ de texte long qui n’est pas aussi dans « fields ».',
        'phone_too_short' => 'Numéro trop court : :min chiffres au moins.',

        'unknown_field' => 'Champ inconnu : :field. Voir suitecrm-describe-module.',
    ],

    'warnings' => [
        'assigned_to_other' => 'La fiche sera attribuée à une autre personne : selon ses droits, l’auteur pourrait ne plus la voir.',
        'value_never_seen' => 'Valeur jamais vue dans le champ :field : vérifier qu’elle existe dans SuiteCRM.',
        'long_text_replaced' => 'Le texte de :field (:before caractères) sera remplacé en entier par un texte de :after caractères : la fin de l’ancien, peut-être jamais lue, sera perdue. Pour ajouter à la suite, utiliser « append ».',
    ],

    'notes' => [
        'not_in_calendar' => 'La fiche est bien créée, mais elle n’apparaîtra pas dans le calendrier : SuiteCRM n’a pas accepté d’ajouter la personne aux participants. L’administrateur doit mettre à jour l’extension « Correctifs de SuiteCRM ». D’ici là, modifier la fiche dans SuiteCRM et s’ajouter aux participants. Ne pas la créer une seconde fois.',
        'preview' => 'Rien n’est encore écrit. Montrer cet aperçu à la personne. Si elle accepte, refaire le même appel avec confirmation_token (valable :minutes minutes, une seule fois).',
        'field_values' => 'Valeurs vues dans les fiches récentes que cette personne peut lire : la liste peut être incomplète.',
    ],

];
