<?php

return [

    'home' => [
        'title' => 'Votre SuiteCRM dans Claude',
        'intro' => 'Ce service donne à Claude un accès à SuiteCRM, avec vos propres droits : il ne voit que ce que vous voyez.',
        'address' => 'Adresse à donner à Claude, dans ses réglages, pour ajouter le connecteur :',
        'signed_in' => 'Vous êtes connecté en tant que :name.',
        'signed_out' => 'Vous n’avez rien à faire ici : Claude vous amènera à la connexion. Connectez-vous seulement pour couper son accès.',
        'sign_in' => 'Se connecter avec SuiteCRM',
        'disconnect' => 'Déconnecter Claude de SuiteCRM',
        'disconnect_help' => 'L’accès donné à Claude est supprimé tout de suite, sur tous vos appareils. Vous pourrez le redonner depuis Claude.',
        'disconnected' => 'C’est fait : Claude n’a plus accès à votre SuiteCRM.',
    ],

    'authorize' => [
        'title' => ':client demande l’accès à SuiteCRM',
        'intro' => 'Vous êtes connecté en tant que :name. Si vous acceptez, :client pourra, en votre nom :',
        'read' => 'chercher et lire des fiches (comptes, contacts, opportunités, activités…) ;',
        'write' => 'créer et modifier des fiches, après vous en avoir montré un aperçu ;',
        'no_write' => 'mais ni créer, ni modifier, ni supprimer quoi que ce soit ;',
        'rights' => 'toujours dans la limite de vos droits SuiteCRM. Il ne reçoit jamais votre mot de passe.',
        'destination' => 'Vous serez ensuite renvoyé vers :host.',
        'approve' => 'Accepter',
        'deny' => 'Refuser',
    ],

    'sign_in_failed' => [
        'retry' => 'Réessayer',
        'open_suitecrm' => 'Ouvrir SuiteCRM',
        'expired' => [
            'title' => 'Connexion à recommencer',
            'text' => 'Cette demande de connexion n’est plus valable. Connectez-vous à SuiteCRM si ce n’est pas fait, puis cliquez sur « Réessayer ».',
        ],
        'refused' => [
            'title' => 'Accès refusé',
            'text' => 'Vous avez refusé l’accès dans SuiteCRM : rien n’a été donné à Claude.',
        ],
        'rejected' => [
            'title' => 'SuiteCRM a refusé la connexion',
            'text' => 'Connectez-vous à SuiteCRM, puis cliquez sur « Réessayer ». Si cela continue, prévenez votre administrateur.',
        ],
        'unreachable' => [
            'title' => 'SuiteCRM ne répond pas',
            'text' => 'Réessayez dans quelques minutes.',
        ],
        'misconfigured' => [
            'title' => 'Service mal réglé',
            'text' => 'Le lien avec SuiteCRM n’est pas bon. Prévenez votre administrateur.',
        ],
    ],

];
