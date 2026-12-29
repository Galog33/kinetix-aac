<?php

return [
    'title' => 'Privacy Policy',
    'description' => 'What data we store and how they are used',
    'icon' => 'lock',
    'intro' => "This policy explains what personal data {$server} holds and why, according to the General Data Protection Act (LGPD).",
    'sections' => [
        ['title' => 'Data We Save', 'body' => '<ul><li><strong>Account:</strong> account name, e-mail, password (protected only in encrypted format) and creation date.</li><li><strong>Access:</strong> IP address, date and time of logins and open sessions, for account security.</li><li><strong>Game:</strong> characters, progress, deaths, guilds and ticket messages.</li><li><strong>Connections:</strong> if you link Google, Discord or Twitch, we save the identifier and the name of that account.</li><li><strong>Purchases:</strong> What was purchased, value and date. Payment data gets Stripe.</li></ul>'],
        ['title' => 'What We Use', 'body' => '<p>To keep your account running, regain access, protect against hacks and cheats, deliver purchases, respond tickets and show the public information of the game (rankings, character page, guilds). We do not sell your data.</p>'],
        ['title' => 'What Public Is', 'body' => '<p>Name, level, vocation, guild, deaths and other account characters (less than those marked as hidden) appear on the public pages of the site. E-mail and IP are never shown.</p>'],
        ['title' => 'Your Rights', 'body' => '<p>You can view and fix your data on your account page, unlink external accounts and ask for account deletion. For other orders, open a ticket in the Account category.</p>'],
        ['title' => 'Cookies', 'body' => '<p>See our <a href="'.route('legal.show', 'cookies').'" class="rt-link">Cookie Policy</a>.</p>'],
    ],
];
