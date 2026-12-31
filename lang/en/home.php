<?php

/*
 * Home: the authenticated landing page.
 */

return [

    'head' => 'Home',

    // Chosen in the browser's time zone; :name is the learner's first name.
    'greeting' => [
        'morning' => 'Good morning, :name',
        'afternoon' => 'Good afternoon, :name',
        'evening' => 'Good evening, :name',
    ],

    // Under the greeting: :position is the unit number, :level the CEFR code, :title the unit name.
    'subtitle' => [
        'current' => 'You\'re on unit :position of :level · :title',
        'done' => 'You have completed every lesson available so far.',
    ],

    'empty' => [
        'title' => 'Your lessons are on their way',
        'body' => 'Lessons, practice and exams will appear here as each section opens. There is nothing to do yet — come back soon.',
    ],

    'continue' => [
        'eyebrow' => 'Continue where you left off',
        // :position is the unit number, :level the CEFR code, :type the lesson type.
        'where' => 'Unit :position of :level · :type',
        'start' => 'Start',
        'resume' => 'Continue',
        // The button's accessible name: :action is Start or Continue, :title the lesson.
        'action_label' => ':action: :title',
        // :answered and :total count the lesson's exercises.
        'exercises' => ':answered of :total exercises completed',
        'done' => [
            'title' => 'You have completed every lesson',
            'body' => 'Nothing is left to continue. Revisit any lesson whenever you like.',
            'link' => 'Browse lessons',
        ],
        // Every lesson of the unlocked levels is done and other levels are still locked.
        'locked' => [
            'title' => 'You have completed every lesson open to you',
            'body' => 'The next lessons are in a locked level. Revisit any lesson whenever you like.',
        ],
    ],

    'levels' => [
        'title' => 'Level path',
        // :code is the CEFR code (A1), :title the level name.
        'progress' => 'Progress in :code',
        'state' => [
            'not_started' => 'Not started',
            'in_progress' => 'In progress, :percentage%',
            'completed' => 'Completed, :percentage%',
            'coming_soon' => 'Coming soon',
        ],
    ],

    // Under the Level path: why the current level's exam is or is not open yet. :level is the CEFR code.
    'examNotice' => [
        // :count is the number of lessons left in the level.
        'lessons_pending' => '{1} The :level exam unlocks after :count more lesson|[2,*] The :level exam unlocks after :count more lessons',
        // :accuracy is the learner's current practice accuracy in the level.
        'accuracy_low' => 'Reach 80% in :level practice to unlock the exam (now :accuracy%)',
        'ready' => 'The :level exam is ready',
    ],

];
