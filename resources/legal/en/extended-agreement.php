<?php

return [
    'title' => "Contrato Estendido {$server}",
    'description' => 'Extended terms for paid services (VIP and Coins)',
    'icon' => 'credit-card',
    'sections' => [
        ['title' => 'Terms and Conditions for Paid Services', 'body' => '<p>Estes termos complementam o <a href="'.route('legal.show', 'agreement')."\" class=\"rt-link\">Contrato de Serviço</a> and define the conditions under which the administration of {$server} provides VIP time, Coins and subscriptions (the \"Paid Services\").</p>"],
        ['title' => 'Objeto', 'clauses' => [
            'O tempo VIP libera, enquanto durar, os benefícios da conta VIP descritos na página <a href="'.route('vip').'" class="rt-link">VIP &amp; Loyalty</a>.',
            'Coins are a virtual currency used only within the game and the site. They have no value in cash, no interest and cannot be exchanged back for money.',
            'Subscriptions are charged every month and credit the benefit of the plan to each confirmed collection.',
        ]],
        ['title' => 'Payment and Delivery', 'clauses' => [
            'The Paid Services are paid in advance. Payments are processed by Stripe, and the card or PIX data never goes through our website.',
            'Coins are credited as soon as payment is confirmed. VIP time is credited as soon as no account character is online.',
            'If credit does not appear within 24 hours, open a ticket in the Payment category with the voucher.',
        ]],
        ['title' => 'Right of Dropout', 'clauses' => [
            'You can give up the purchase in up to 7 days, without needing to justify, provided the Coins or VIP time purchased have not yet been used.',
            'Confirmed withdrawal, the amount is returned by the same means of payment, within the payment processor\'s timeframe.',
            'Coins spent and VIP time already started are not refunded, except in cases provided for in law.',
            'Subscriptions may have the renewal cancelled at any time in the Shop; the period already paid continues to be valid until the end.',
        ]],
        ['title' => 'End of Benefits', 'clauses' => [
            'When the VIP time is up, the account is back free and the VIP benefits are no longer worth it.',
            'Contesting an already credited payment (chargeback) without talking to the staff before can lead to the account blocking until the situation is resolved.',
        ]],
        ['title' => 'Account Security', 'clauses' => [
            'You are responsible for protecting your access data. Sharing the password is prohibited, and the staff never asks for your password.',
            'The administration does not answer for Paid Services lost for account invasion caused by user carelessness.',
        ]],
        ['title' => 'Suspension and Exclusion', 'clauses' => [
            'Contas punidas por violar as <a href="'.route('legal.show', 'rules').'" class="rt-link">Regras do Servidor</a> they are not entitled to reimbursement, nor to the VIP time that has ceased to be used during the punishment.',
            'Before punishing for suspected use of prohibited programs, the staff can check the player within the game.',
        ]],
        ['title' => 'Closure of the Service', 'clauses' => [
            'If the server is closed, the notice will be published in advance and sales will be suspended from it.',
        ]],
        ['title' => 'Final Provisions', 'clauses' => [
            'These terms follow Brazilian laws, in particular the Civil Code and the Consumer Protection Code.',
            'If any clause is considered invalid, the others continue to be valid.',
            'Ao confirmar uma compra, você aceita estes termos eletronicamente, conforme o <a href="'.route('legal.show', 'membership').'" class="rt-link">Contrato de Adesão Eletrônico</a>.',
        ]],
    ],
];
