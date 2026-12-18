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
        'practice' => [
            'action' => 'Practice',
            // :answered and :total count the lesson's exercises.
            'completed' => ':answered of :total exercises completed',
        ],
        'navigation' => 'Lesson navigation',
        'previous' => 'Previous',
        'next' => 'Next',
    ],

    // Vocabulary cards on the lesson page.
    'vocabulary' => [
        'title' => 'Vocabulary',
        'kind' => [
            'word' => 'Word',
            'phrasal_verb' => 'Phrasal verb',
            'expression' => 'Expression',
        ],
        // :term is the word or phrase spoken aloud.
        'listen_term' => 'Listen to “:term”',
        'listen_example' => 'Listen to the example for “:term”',
    ],

    'markdown' => [
        // Names the horizontally scrollable box around a wide table.
        'table' => 'Scrollable table',
    ],

    // Reading texts and listening audio on a skills lesson.
    'passages' => [
        'title' => 'Reading and listening',
        'notice' => 'Practice with these passages arrives later. For now, read and listen.',
        'kind' => [
            'reading' => 'Reading',
            'listening' => 'Listening',
        ],
        // :title is the passage title.
        'player' => 'Audio: :title',
        'audio_coming_soon' => 'Audio coming soon',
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
