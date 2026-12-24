<?php

/*
 * Ready-made requests, shown by Claude in its menu.
 */
return [

    'prepare-meeting' => [
        'title' => 'Préparer un rendez-vous',
        'description' => 'Réunit ce que SuiteCRM sait d’une personne ou d’une entreprise avant de la rencontrer.',
        'argument' => 'Personne ou entreprise rencontrée (nom ou adresse e-mail)',
        'text' => <<<'TEXT'
            Prépare mon rendez-vous avec : :who

            1. Retrouve la fiche dans SuiteCRM (par adresse e-mail si c’en est une, sinon par nom dans les contacts, les prospects et les comptes). S’il y a plusieurs fiches possibles, demande-moi laquelle.
            2. Lis la fiche, son compte, ses affaires en cours et ses dernières activités.
            3. Rédige une page : qui est-ce, où en est la relation, ce qui a été dit récemment, affaires en cours (étape, montant, échéance), tâches en retard, trois questions à poser.

            Donne le lien de chaque fiche citée. Dis ce que tu n’as pas trouvé, sans rien inventer. Ne modifie rien dans SuiteCRM.
            TEXT,
    ],

    'review-account' => [
        'title' => 'Faire le point sur un compte',
        'description' => 'Résume un compte : contacts, affaires, tickets, dernières activités, points d’attention.',
        'argument' => 'Nom du compte',
        'text' => <<<'TEXT'
            Fais le point sur le compte : :account

            1. Retrouve le compte dans SuiteCRM. S’il y en a plusieurs, demande-moi lequel.
            2. Lis sa fiche, ses contacts, ses affaires, ses tickets s’il y en a, et ses dernières activités.
            3. Résume : l’essentiel du compte, les personnes à connaître, les affaires en cours, ce qui s’est passé dernièrement, les points d’attention (affaire sans activité récente, tâche en retard, information manquante).

            Donne le lien de chaque fiche citée. Dis si une liste est incomplète. Ne modifie rien dans SuiteCRM.
            TEXT,
    ],

    'open-opportunities' => [
        'title' => 'Mes affaires en cours',
        'description' => 'Liste vos affaires ouvertes, par échéance, avec celles à relancer.',
        'argument' => 'Période de clôture prévue, par exemple « ce trimestre » (facultatif)',
        'text' => <<<'TEXT'
            Fais le point sur mes affaires en cours dont la clôture est prévue : :period

            1. Trouve mon identifiant avec suitecrm-whoami, puis les étapes de vente avec suitecrm-list-field-values.
            2. Cherche les affaires qui me sont assignées, sans celles qui sont gagnées ou perdues, triées par date de clôture. Lis toutes les pages.
            3. Présente un tableau : affaire, compte, étape, montant, date de clôture, puis celles à relancer (date dépassée ou sans activité récente).

            Donne le lien de chaque affaire. Dis si la liste est incomplète. Ne modifie rien dans SuiteCRM.
            TEXT,
        'text_without_argument' => <<<'TEXT'
            Fais le point sur mes affaires en cours.

            1. Trouve mon identifiant avec suitecrm-whoami, puis les étapes de vente avec suitecrm-list-field-values.
            2. Cherche les affaires qui me sont assignées, sans celles qui sont gagnées ou perdues, triées par date de clôture. Lis toutes les pages.
            3. Présente un tableau : affaire, compte, étape, montant, date de clôture, puis celles à relancer (date dépassée ou sans activité récente).

            Donne le lien de chaque affaire. Dis si la liste est incomplète. Ne modifie rien dans SuiteCRM.
            TEXT,
    ],

];
