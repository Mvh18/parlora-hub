<?php

/*
 * Level access: the forbidden page and the message a locked level answers with.
 */

return [

    // A 403 from a study route; `fetch` callers get `locked` as the JSON message.
    'locked' => 'This level is locked.',

    'forbidden' => [
        'head' => 'Locked',
        'title' => 'This level is locked',
        'body' => 'You can study a level once it is unlocked. Keep going with the levels open to you on Home.',
        'home' => 'Back to Home',
    ],

    // A level's access on Home and in Lessons; :score is the best passing exam score.
    'status' => [
        'locked' => 'Locked',
        'passed' => 'Passed with :score%',
    ],

];
