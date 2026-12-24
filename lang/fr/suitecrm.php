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
        'unknown_field' => 'Champ inconnu : :field. Voir suitecrm-describe-module.',
    ],

    'notes' => [
        'field_values' => 'Valeurs vues dans les fiches récentes que cette personne peut lire : la liste peut être incomplète.',
    ],

];
