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

    // The exercise player: /lessons/{key}/practice.
    'player' => [
        // :title is the lesson.
        'head' => 'Practice: :title',
        'back' => 'All practice',
        // :code is the CEFR code, :position the unit number, :title the unit.
        'where' => ':code · Unit :position · :title',
        'progress' => 'Exercises',
        // :number is the exercise's place in the lesson, :state its last result.
        'segment' => 'Exercise :number: :state',
        'state' => [
            'correct' => 'right',
            // :score is a percentage.
            'partial' => 'partly right, :score%',
            'wrong' => 'wrong',
            'self_assessed' => 'self-assessed, :score%',
            // Scored in another tab, so the score is not known here.
            'self_assessed_elsewhere' => 'self-assessed',
            'pending' => 'score pending',
            'unanswered' => 'not answered',
        ],
        // :number of :total exercises in the lesson.
        'counter' => 'Exercise :number of :total',
        'last_try' => 'Last try: :score%',
        'self_assessed' => 'Self-assessed: :score%',
        'self_assessed_elsewhere' => 'Self-assessed',
        'pending' => 'Score pending',
        'check' => 'Check',
        'skip' => 'Skip',
        'try_again' => 'Try again',
        'continue' => 'Continue',
        'summary' => 'See summary',
    ],

    'feedback' => [
        'correct' => 'Correct!',
        'partial' => 'Almost there',
        'wrong' => 'Not quite',
        // :right items right of :total, :percentage the score.
        'score' => ':right of :total · :percentage%',
        'expected' => 'Expected answer',
        'explanation' => 'Why',
        'right' => 'Right',
        'wrong_item' => 'Wrong',
        // :value is the expected text of a gap, option or word.
        'expected_item' => 'Expected: :value',
    ],

    // Writing and speaking: the learner scores their own answer.
    'assessment' => [
        'title' => 'Score your answer',
        'hint' => 'Compare your answer with the model and give yourself points for each line.',
        'answer' => 'Your answer',
        'answer_saved' => "Your answer is saved, but it can't be shown again here.",
        'model' => 'Model answer',
        'total_label' => 'Your score',
        // :points given of :total in the rubric.
        'total' => ':points of :total',
        'save' => 'Save score',
        'later' => 'Score later',
        'saved' => 'Score saved',
        'note' => 'You score this one yourself, so it does not count towards the 80% practice accuracy.',
        'elsewhere' => 'You already scored this answer',
        'loading' => 'Loading your answer to score…',
        'load_failed' => "We couldn't load your pending score. Check your connection and try again.",
        'save_failed' => "We couldn't save your score. Check your connection and try again.",
    ],

    'answer' => [
        'choose_one' => 'Choose one answer.',
        'choose_many' => 'Choose every right answer.',
        // :number of :total gaps in the sentence.
        'gap' => 'Gap :number of :total',
        'keyword' => 'Use the word',
        'source' => 'Original sentence',
        'rewrite' => 'Your sentence',
        // :count words typed, :max allowed.
        'words' => ':count of :max words',
        'reorder' => [
            'hint' => 'Tap the words in the right order. Tap a placed word to return it.',
            'answer' => 'Your answer',
            'bank' => 'Words to place',
            'placeholder' => 'Your answer appears here.',
            // :word is the token that was tapped.
            'return' => 'Return :word',
            'placed' => 'Placed :word.',
            'returned' => 'Returned :word.',
            // :answer is the words placed so far, in order.
            'line' => 'Your answer: :answer',
            'empty_line' => 'Your answer is empty',
        ],
        'matching' => [
            'hint' => 'Tap a phrase, then tap its match. Tap a paired item to undo the pair.',
            'left' => 'Phrases',
            'right' => 'Matches',
            // :text is the item, :number its pair.
            'paired' => ':text, pair :number',
        ],
        'dictation' => [
            'play' => 'Play the audio',
            'plays_left' => ':count play left|:count plays left',
            'no_plays' => 'No plays left',
            'input' => 'What you hear',
            'no_audio' => "Audio isn't available yet",
            'no_audio_body' => 'Skip this dictation for now: it does not count until its audio arrives.',
            'heard' => 'Word by word',
        ],
        'writing' => [
            'input' => 'Your text',
            // :count words typed; :min and :max are the range the task asks for.
            'inside' => ':count words, within :min to :max.',
            'short' => ':count words: write at least :min.',
            'long' => ':count words: write at most :max.',
        ],
        'speaking' => [
            'preparing' => "Get ready: think about what you'll say",
            'ready' => 'Ready when you are',
            'start_now' => 'Start recording now',
            'start' => 'Start recording',
            // :max is the time limit, as m:ss.
            'limit' => 'Up to :max. Hub asks for your microphone when you start.',
            'requesting' => 'Waiting for your microphone…',
            'recording' => 'Recording',
            // :elapsed is the time recorded so far, as m:ss.
            'elapsed' => ':elapsed / :max',
            'auto_stop' => 'Recording stops by itself at :max.',
            'stop' => 'Stop recording',
            'cancel' => 'Cancel',
            // :time is the recording's length, as m:ss.
            'review' => 'Your recording · :time',
            'player' => 'Your recording',
            'review_hint' => "Listen back before you send it. Next you'll compare it with a model answer and score yourself.",
            'again' => 'Record again',
            'send' => 'Send recording',
            'too_large' => [
                'title' => 'This recording is too large',
                'body' => 'It was not sent. Record a shorter one.',
            ],
            'denied' => [
                'title' => "Hub can't use your microphone",
                'body' => 'Allow microphone access for this site in your browser settings, then start recording again. You can also skip this exercise.',
            ],
            'failed' => [
                'title' => "We couldn't record your voice",
                'body' => 'Check that a microphone is connected and that no other app is using it, then start recording again. You can also skip this exercise.',
            ],
            'unsupported' => [
                'title' => "This browser can't record here",
                'body' => 'Recording needs an up-to-date browser and a secure (HTTPS) address. You can skip this exercise.',
            ],
        ],
    ],

    'passage' => [
        // :title is the passage.
        'reading' => 'Reading: :title',
        'listening' => 'Listening: :title',
        'player' => 'Audio: :title',
        'audio_coming_soon' => 'Audio coming soon',
    ],

    'error' => [
        'locked' => [
            'title' => 'This level is locked',
            'body' => "Pass the previous level's exam to practise this lesson.",
            'link' => 'Back to Practice',
        ],
        // :seconds is the wait the server asked for.
        'rate_limited' => "You're answering very fast. Try again in :seconds seconds.",
        'rate_limited_now' => "You're answering very fast. Wait a moment and try again.",
        'network' => "We couldn't check your answer. Check your connection and try again.",
        'retry' => 'Retry',
        'conflict' => 'This answer was already scored.',
        'not_found' => 'This exercise is no longer available. Skip it to go on.',
        'invalid' => 'Your answer could not be checked.',
    ],

    'summary' => [
        'title' => 'Lesson summary',
        'accuracy' => 'Lesson accuracy',
        // :percentage is the share right on the last try.
        'percentage' => ':percentage%',
        'no_accuracy' => 'No checked answers yet',
        // :answered of :total exercises, self-assessed included.
        'answered' => ':answered of :total answered',
        'level' => ':code practice accuracy',
        // :threshold is the share the level exam needs.
        'threshold' => 'The :code exam needs :threshold%.',
        'ready' => 'You are above the :threshold% the exam needs.',
        'exercises' => 'Exercises',
        // :number is the exercise's place in the lesson.
        'row' => 'Exercise :number',
        'try_again_label' => 'Try exercise :number again',
        'complete' => 'Mark lesson as complete',
        'completed' => 'You completed this lesson.',
        'note' => 'Answering every exercise does not complete the lesson: mark it when you are ready.',
        'lesson' => 'Back to the lesson',
    ],

];
