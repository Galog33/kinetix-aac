<?php

// Regras do servidor. Cada seção vira um painel; cada item [título, resumo, explicação] abre ao clicar.
// $server = nome do servidor. Texto em HTML simples.
return [
    'title' => "{$server} Rules",
    'description' => 'Game rules and player conduct guidelines',
    'icon' => 'shield',
    'intro' => "The {$server} staff can intervene in any conduct that harms the game, whether within the game, on the site or on official community channels. Among these conducts are, without limiting to them, the offences below. Punishment depends on the severity and history of the account: warning, silencing, temporary banishment or definitive exclusion.",
    'sections' => [
        ['title' => '1 - Names', 'items' => [
            ['A) Name that mimics the staff', 'Don\'t use names that go by the staff or the administration.', 'Names with "GM", "CM", "Tutor", "Admin", "Support" or similar, or imitating a staff member\'s name, are not allowed. The character can be renamed or blocked without warning.'],
            ['B) Offensive name', 'Offensive or disrespectful names are forbidden.', 'This includes swearing, insults, references to discrimination, crimes, drugs, sexual content and extremism. It also applies to guild names, rank and guild nicknames.'],
            ['C) Inappropriate name', 'Names should match the environment of the game.', 'Senseless names formed only to bypass the filter, advertising of other servers or websites and names that mimic another player to deceive third parties can be renamed by the staff.'],
        ]],
        ['title' => '2 - Cheating', 'items' => [
            ['A) Exploiting bugs', 'It\'s forbidden to exploit game failures.', 'Using a failure purposely to gain advantage (items, money, experience, PvP or any other aspect) is prohibited. Anyone finding a fault should inform you by a ticket in the Bug category. In addition to the punishment, the staff can remove what was obtained with the failure.'],
            ['B) Unauthorised programmes', 'Bots, macros and modified customers are prohibited.', 'Only the official client of the server is allowed and the functions it offers itself. Programs that play for you, read the memory of the game, or automate actions give ban.'],
            ['C) Missing game', 'The character can\'t hunt alone while you\'re away.', 'Hunting, collecting or killing creatures without being present on the computer is prohibited, even using only client functions. Training in exercise weapons or in training areas is tolerated.'],
            ['D) Staff checks', 'Respond to staff checks.', 'The staff can talk to your character to check if you are playing. Ignore verification or reply with debauchery can be treated as missing game.'],
            ['E) Other person\'s account', 'It\'s forbidden to access someone else\'s account.', 'Trying to find passwords, fool players to get access data or enter third-party accounts gives definitive deletion. The staff never asks for your password.'],
            ['F) Handling', 'Don\'t match results to fool the game.', 'It is forbidden to combine deaths, guild wars, rankings or auctions in Char Bazaar to inflate results or transfer values in disguise.'],
        ]],
        ['title' => '3 - Messages and Statements', 'items' => [
            ['A) Ofensas', 'Respect the other players.', 'Insults, harassment, threats, racism, machismo, homophobia, any other form of discrimination and apology extremism are prohibited in all channels of the game and the community.'],
            ['B) Personal data', 'Do not disclose or request personal data.', 'Address, phone, documents, photos and access data of someone else can never be shared or requests.'],
            ['C) Propaganda', 'Do not disclose other servers or products.', 'Disclosure of other servers, websites, stores or services without staff authorization is prohibited.'],
            ['D) Spam', 'Don\'t get in the way of public channels.', 'Repeated, meaningless or excessive messages on public channels can result in silence.'],
            ['E) False information', 'Don\'t spread lies about the server or the staff.', 'Announcing fake events, raffles or punishments, or passing through the staff to cheat players, is forbidden.'],
        ]],
        ['title' => '4 - Sales', 'items' => [
            ['A) Char Bazaar', 'Characters can only be negotiated by Char Bazaar.', 'The sale of characters must be made by Char Bazaar of the game. Negotiations on the outside have no guarantee, and the staff does not recover lost characters that way.'],
            ['B) Announcements', 'To announce a character, he needs to be at Char Bazaar.', 'Announcing in the game the sale of a character that is not at auction at Char Bazaar is not allowed.'],
            ['C) Sale for real money', 'Selling items, gold or accounts for real money outside the official system is prohibited.', 'Announcing or making such sales within the game or on official channels can lead to the punishment of those who sell and those who buy. Frauds in negotiations have zero tolerance.'],
            ['D) Market', 'Use the market with common sense.', 'Mass purchases and sales of Coins in the market to move values in disguise can be investigated, and the account can be blocked during analysis.'],
        ]],
        ['title' => '5 - Conduct on Channels', 'items' => [
            ['A) Help', 'Use the Help channel only for questions about the game.', 'Questions and answers about the game. Parallel conversations, announcements and provocations on this channel can result in silence.'],
            ['B) Trade', 'Ads only on the trade channels, in moderation.', 'Repeating the same ad often followed is treated as spam.'],
            ['C) General channels', 'Communicate respectfully.', 'General channels are for conversation between players, always with respect and no offense.'],
            ['(d) Trade characters', 'Don\'t leave characters standing in the depots selling.', 'Characters used only for commerce cannot stand within the depots of cities, occupying the space of other players.'],
        ]],
        ['title' => '6 - Staff and Legal Issues', 'items' => [
            ['A) Pretend to be of the staff', 'It\'s forbidden if you pass the staff.', 'Pretending to be a staff member, in the name, message or attitude, to deceive other players leads to serious punishment.'],
            ['B) False information', 'Don\'t spread lies about the server or the staff.', 'Sanctions, charges without proof and false announcements of events, raffles or punishments on behalf of the server are prohibited.'],
            ['C) Server attacks', 'Don\'t attack or help attack the server services.', 'Attacks on the game, website or infrastructure (e.g. topple the server or invade systems) give definitive deletion and can be taken to the authorities.'],
            ['D) Laws', 'Comply with the law.', 'Players must respect the laws of the country in everything they do in the game and in the community.'],
            ['E) Staff guidelines', 'Follow the guidance of the staff.', 'During a check or service, follow what the staff asks. Staff members do not give items, levels or advantages; whoever offers this on behalf of the staff is trying to deceive you. Contests should be made by ticket, with education.'],
        ]],
    ],
    'outro' => '<p>Any violation or attempted violation of these rules may result in temporary punishments for characters and accounts. In more serious cases, skills, attributes and items may be removed or changed, and characters and accounts may be deleted for good, without compensation. Punishment is proportional to the severity of the infringement and the player\'s history, and is decided by the staff, and may be applied without notice.</p>'
        .'<p>These rules can change at any time. Changes are announced in the site news.</p>'
        .'<p>If your account or one of your characters is penalized, the violation, reason and duration appear on your <a href="'.route('account').'" class="rt-link">account page</a>.</p>',
];
