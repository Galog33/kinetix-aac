<?php

// Contrato de Serviço. 'clauses' vira cláusulas numeradas (1.1., 1.2., ...) dentro de cada seção.
return [
    'title' => "Service Contract {$server}",
    'description' => 'Terms of service for use of the game and website',
    'icon' => 'file-text',
    'sections' => [
        ['title' => 'Introduction', 'clauses' => [
            "By accessing this site or creating an account on {$server}, you confirm that you have read and agree to this agreement and the other documents published under <a href=\"".route('legal').'" class="rt-link">Legal Documents</a>.',
            "This contract defines the conditions under which the administration of {$server} provides an account for you to play the {$server} .",
            'If you do not agree to these terms, do not use the site or the game. To continue using the service means to accept these terms completely.',
            'These terms can be updated by changes in the law or by decision of the administration. Always worth the version published on this page.',
        ]],
        ['title' => 'Age and Conscious Use', 'clauses' => [
            'Under 18 years old can only play with the consent of parents or guardians, who account for the use of the account.',
            'Playing for a long time can harm both physical and mental health. Take breaks, sleep well and seek help if you feel that you have lost control over game time.',
        ]],
        ['title' => 'Exemption from Liability', 'clauses' => [
            "The {$server} is offered in the state in which it is located, with no guarantee of continuous operation, no errors or no security failures.",
            'The use of the client and the game is your responsibility. The server can stay out of the air for maintenance, updates or technical failures, without compensation.',
            'The administration does not respond to events that are beyond its control, such as power or internet falls, attacks by third parties and external service failures.',
        ]],
        ['title' => 'Limitation of Liability', 'clauses' => [
            'Administration does not account for loss of data, items or progress caused by failures, nor for indirect damage resulting from the use or impossibility of using the service, except in cases provided by law.',
            'Negotiations between players made outside the official systems of the game are the responsibility of those who make them.',
        ]],
        ['title' => 'User Obligations', 'clauses' => [
            'You must follow the <a href="'.route('legal.show', 'rules').'" class="rt-link">Server Rules</a>. Failure to comply may result in account suspension or deletion.',
            'You are responsible for keeping your access data secure and for everything done with your account. Please provide a valid email as it is used to recover the account.',
            'Game characters, items and coins are not player\'s property: they are server data given for use within the game.',
        ]],
        ['title' => 'Data Protection', 'clauses' => [
            'Your personal data is handled in accordance with Brazil’s General Data Protection Law (LGPD) and our <a href="'.route('legal.show', 'privacy').'" class="rt-link">Privacy Policy</a>.',
            'The administration does not respond by improper access caused by user carelessness with its own password.',
        ]],
        ['title' => 'Game Changes', 'clauses' => [
            'The content of the game (maps, creatures, items, rates and systems) can change at any time.',
            'A resumption of the world (reset) will be notified in advance in the site news.',
        ]],
        ['title' => 'Final Provisions', 'clauses' => [
            'This contract, along with the other legal documents, forms the complete agreement between you and the administration on the use of the game and the website.',
            'If any clause is considered invalid, the others continue to be valid.',
            'These terms follow Brazilian laws.',
        ]],
    ],
];
