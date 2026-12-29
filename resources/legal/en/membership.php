<?php

return [
    'title' => 'Electronic Adherence Agreement',
    'description' => 'Terms of the electronic membership contract',
    'icon' => 'pen-line',
    'sections' => [
        ['title' => 'Introduction', 'clauses' => [
            "By creating an account on {$server} or confirming a purchase in the Store, you agree to the documents published under <a href=\"".route('legal').'" class="rt-link">Legal Documents</a>.',
            'This membership is done via the internet, marking the acceptance box. This click has the same value as a subscription.',
            'If you do not agree with these documents, do not create the account or shop.',
            'Documents can be updated. Always worth the version published on the site, and important changes are warned in the news.',
        ]],
        ['title' => 'Registration of Accession', 'clauses' => [
            'We save the date and time of creation of the account and each purchase, along with the IP address from where it was made.',
            'Esses registros servem de prova da adesão e são tratados conforme a <a href="'.route('legal.show', 'privacy').'" class="rt-link">Política de Privacidade</a>.',
        ]],
        ['title' => 'Responsabilidade', 'clauses' => [
            "O {$server} é oferecido no estado em que se encontra, sem garantia de funcionamento contínuo, como descrito no <a href=\"".route('legal.show', 'agreement').'" class="rt-link">Contrato de Serviço</a>.',
            'Under 18 years of age can only join with parental or guardian permission, especially for shopping.',
        ]],
    ],
];
