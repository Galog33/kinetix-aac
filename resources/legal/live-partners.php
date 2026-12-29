<?php

// 'cards': [título, texto, selo ('required' | 'forbidden' | null), ícone]
return [
    'title' => 'Live Partners Rules',
    'description' => 'Partner program rules for streamers',
    'icon' => 'twitch',
    'intro' => "Estas são as regras do programa de parceiros do {$server}, válidas para todos os canais participantes. A inscrição é feita na página <a href=\"".route('account.twitch').'" class="rt-link">Twitch</a> It\'s your business.',
    'cards' => [
        ['No connection with Twitch', "{$server} and the partner program are not sponsored, administered or affiliated to Twitch. Twitch is only used to link the participant's channel.", null, 'shield'],
        ["{$server} Rules", 'The participant must follow the Server Rules, the Service Agreement, the Extended Agreement, the Accession Agreement and the other documents of this page.', 'required', 'file-text'],
        ['Compulsory Webcam', 'The webcam needs to be connected to the broadcasts throughout the entire program.', 'required', 'eye'],
        ['No minimum metrics', 'There are no minimum of followers, spectators or live hours. We look for organized, active channels that respect the community.', null, 'users'],
        ["Exclusive content of {$server}", "While participating in the program, the channel must transmit only content of {$server} .", 'required', 'radio'],
        ['Other games', 'You are not allowed to broadcast other games with the channel linked to the program. If you want to broadcast another game, quit the program first.', 'forbidden', 'x'],
        ['Sem reruns ou lives artificiais', 'Reruns, recorded videos presented as live and any practice to inflate audiences are not allowed.', 'forbidden', 'x'],
        ['Priorize raids para criadores menores', "Whenever possible, use Twitch raids to support smaller {$server} creators.", null, 'sparkles'],
        ['Clear titles', 'Do not use in the title of live promises of advantages in the game that do not exist, nor do we have to deceive the viewers.', 'forbidden', 'x'],
        ['Analysis and monitoring', 'All registrations pass through the staff, and the participating channels are accompanied to ensure that the rules are followed. The partnership can be terminated at any time if they are not complied with.', null, 'search'],
        ['It\'s not hiring.', 'Participating in the program does not create work, service or sponsorship links with the server.', null, 'award'],
    ],
];
