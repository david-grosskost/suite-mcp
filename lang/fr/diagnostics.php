<?php

return [

    'checking' => 'Contrôle de :url (API : :api)',
    'ok' => 'Tout est prêt : instance joignable, clés d’API présentes, client OAuth accepté.',

    'problems' => [
        'url_missing' => [
            'title' => 'SUITECRM_URL est vide.',
            'fix' => 'Mettre l’adresse publique de SuiteCRM dans le .env, ex. SUITECRM_URL=https://client.exemple.fr',
        ],
        'url_invalid' => [
            'title' => 'SUITECRM_URL n’est pas une adresse valable.',
            'fix' => 'Seulement https:// et le nom du site, sans chemin : https://client.exemple.fr',
        ],
        'url_not_https' => [
            'title' => 'SUITECRM_URL doit commencer par https://.',
            'fix' => 'Hors du local, les jetons ne circulent jamais en clair.',
        ],
        'internal_url_invalid' => [
            'title' => 'SUITECRM_INTERNAL_URL n’est pas une adresse valable.',
            'fix' => 'La laisser vide, ou en local http://suitecrm-core-app',
        ],
        'client_id_missing' => [
            'title' => 'SUITECRM_CLIENT_ID est vide.',
            'fix' => 'Créer le client OAuth dans SuiteCRM et copier son identifiant : docs/suitecrm.md',
        ],
        'client_secret_missing' => [
            'title' => 'SUITECRM_CLIENT_SECRET est vide.',
            'fix' => 'Copier le secret choisi à la création du client OAuth : docs/suitecrm.md',
        ],
        'unreachable' => [
            'title' => 'L’instance ne répond pas.',
            'fix' => 'Vérifier l’adresse :api, et que SuiteCRM est démarré.',
        ],
        'not_suitecrm' => [
            'title' => 'L’adresse répond, mais pas comme un SuiteCRM 8.',
            'fix' => 'Vérifier :api : l’adresse doit être la racine du site SuiteCRM.',
        ],
        'api_keys_missing' => [
            'title' => 'L’API de SuiteCRM est en erreur : ses clés manquent sans doute.',
            'fix' => 'Créer Api/V8/OAuth2/private.key et public.key dans SuiteCRM : docs/suitecrm.md',
        ],
        'client_unknown' => [
            'title' => 'SuiteCRM ne connaît pas ce client OAuth.',
            'fix' => 'Vérifier SUITECRM_CLIENT_ID : c’est l’identifiant du client, pas son nom.',
        ],
        'client_refused' => [
            'title' => 'SuiteCRM refuse ce client OAuth.',
            'fix' => 'Vérifier SUITECRM_CLIENT_SECRET, et que le type du client est « code d’autorisation ».',
        ],
        'redirect_uri_refused' => [
            'title' => 'L’adresse de retour du client OAuth n’est pas la bonne.',
            'fix' => 'Dans SuiteCRM, mettre exactement : :callback',
        ],
    ],

];
