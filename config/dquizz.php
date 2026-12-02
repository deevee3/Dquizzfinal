<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Report gate slugs
    |--------------------------------------------------------------------------
    |
    | Quizzes listed here gate the detailed results breakdown (dimension
    | scores + outcome "What's Next" content blocks) behind an email
    | unlock on the results page. The score, outcome, share card and
    | outcome CTA stay free. Quizzes not listed keep the ungated
    | results page they have today.
    |
    */

    'report_gate_slugs' => [
        'audit-intake',
    ],

];
