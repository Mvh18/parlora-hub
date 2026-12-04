<?php

/*
 * Lessons: the course index and the lesson pages.
 */

return [

    'head' => 'Lessons',
    'title' => 'Lessons',
    'subtitle' => 'Every level, unit and lesson of the course, in order. Open any lesson to study it.',

    // :code is the CEFR code (A1), :title the level name.
    'level' => ':code · :title',
    'percentage' => ':percentage% complete',
    'unit' => 'Unit :position',
    'lesson_count' => ':count lesson|:count lessons',

    'type' => [
        'grammar' => 'Grammar',
        'vocabulary' => 'Vocabulary',
        'phrasal_verbs' => 'Phrasal verbs',
        'reading' => 'Reading',
        'listening' => 'Listening',
        'writing' => 'Writing',
        'speaking' => 'Speaking',
    ],

    'status' => [
        'not_started' => 'Not started',
        'in_progress' => 'In progress',
        'completed' => 'Completed',
    ],

    // The lesson page.
    'show' => [
        'back' => 'All lessons',
        // :code is the CEFR code, :position the unit number, :title the unit name.
        'where' => ':code · Unit :position · :title',
        'theory' => 'Theory',
        'no_theory' => 'This lesson has no theory yet.',
        'locale' => [
            'label' => 'Theory language',
            'en' => 'English',
            'es' => 'Spanish',
            'en_short' => 'EN',
            'es_short' => 'ES',
        ],
        'complete' => 'Mark as complete',
        'undo' => 'Undo',
        'completed' => 'You completed this lesson.',
        'navigation' => 'Lesson navigation',
        'previous' => 'Previous',
        'next' => 'Next',
    ],

    'markdown' => [
        // Names the horizontally scrollable box around a wide table.
        'table' => 'Scrollable table',
    ],

    'coming_soon' => [
        'title' => 'Coming soon',
        'body' => 'These levels open as their lessons are written.',
    ],

    'empty' => [
        'title' => 'Your lessons are on their way',
        'body' => 'No lessons have been published yet. Come back soon.',
    ],

];
