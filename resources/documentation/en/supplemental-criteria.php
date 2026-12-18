<?php

return [
    '2-2-6' => [
        'name' => 'Timeouts',
        'url' => 'https://www.w3.org/TR/WCAG22/#timeouts',
        'summary' => 'Tell users how long they can be inactive before losing data. This warning is optional if the data stays available for more than 20 hours without user action.',
        'doc' => 'For example, if an application form discards unsaved entries after a period of inactivity, tell users before they begin how many minutes of inactivity will cause them to lose their entries.',
    ],
    '2-3-3' => [
        'name' => 'Animation from Interactions',
        'url' => 'https://www.w3.org/TR/WCAG22/#animation-from-interactions',
        'summary' => 'Let users turn off motion triggered by their interactions, except where the motion is essential to the functionality or information.',
        'doc' => 'For example, if scrolling causes the background to move at a different speed from the foreground, respect the device’s reduced-motion setting and offer a view without that motion.',
    ],
];
