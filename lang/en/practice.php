<?php

/*
 * Practice: the practice index and the exercise player.
 */

return [

    'head' => 'Practice',
    'title' => 'Practice',
    'subtitle' => 'Answer the exercises of each lesson. Your last try on each one counts.',

    'empty' => [
        'title' => 'Practice is on its way',
        'body' => 'Exercises appear here once lessons are imported. Come back soon.',
    ],

    'continue' => [
        'eyebrow' => 'Continue where you left off',
        // :position is the unit number, :level the CEFR code, :type the lesson type.
        'where' => 'Unit :position of :level · :type',
        'action' => 'Continue practice',
        // The button's accessible name: :title is the lesson.
        'action_label' => 'Continue practice: :title',
    ],

    // :answered and :total count the lesson's exercises.
    'exercises_completed' => ':answered of :total exercises completed',
    'completed' => ':answered of :total completed',
    // :percentage is the share of auto-graded exercises right on their last try.
    'right' => ':percentage% right',
    'no_exercises' => 'No exercises yet',

    'level' => [
        // :code is the CEFR code (A1), :title the level name.
        'title' => ':code · :title',
        // :code is the CEFR code, :percentage the level's practice accuracy.
        'accuracy' => ':code practice accuracy: :percentage%',
    ],

    'unit' => 'Unit :position',

    'action' => [
        'start' => 'Start',
        'continue' => 'Continue',
        'again' => 'Practice again',
        // The link's accessible name: :action is the visible label, :title the lesson.
        'label' => ':action: :title',
    ],

];
