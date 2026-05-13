<?php

declare(strict_types=1);

return [
    'python-basics' => [
        'focus' => [
            'support' => [
                'driving_question' => 'How do I tell when Python is treating a value as text and when it is ready for calculation?',
                'success_criteria' => [
                    'I can explain why input values start as text.',
                    'I can repair a broken example by converting values before arithmetic.',
                    'I can read a short script and name what each variable stores.',
                ],
                'reflection_prompt' => 'Which exact line in a basic console program tells you whether the learner understands data types rather than just repeating syntax?',
            ],
            'application' => [
                'driving_question' => 'How can I turn Python basics into a complete, readable console program?',
                'success_criteria' => [
                    'I can trace a short program from input to output.',
                    'I can justify where conversion should happen.',
                    'I can reuse the same structure in a slightly different practical task.',
                ],
                'reflection_prompt' => 'Which part of the worked example would you keep unchanged if the program context changed from notebooks to another everyday problem?',
            ],
            'extension' => [
                'driving_question' => 'How can I reuse the same core Python primitives in a richer, more open-ended task?',
                'success_criteria' => [
                    'I can model several pieces of learner data with clear variable names.',
                    'I can decide which values stay text and which need conversion.',
                    'I can present output cleanly as a structured artifact rather than a single line.',
                ],
                'reflection_prompt' => 'What remains fundamentally “basic Python” in the extension task, even though the context feels more advanced?',
            ],
        ],
    ],
    'conditions-loops' => [
        'focus' => [
            'support' => [
                'driving_question' => 'How do I stop control-flow mistakes before they become infinite loops or wrong branches?',
                'success_criteria' => [
                    'I can read a condition in plain language.',
                    'I can identify which variable must change in a loop.',
                    'I can distinguish assignment from comparison when debugging.',
                ],
                'reflection_prompt' => 'Which structural mistake is easiest to overlook in Python control flow: indentation, comparison, or updating the loop variable?',
            ],
            'application' => [
                'driving_question' => 'How do I map a natural-language task to the right control structure before writing code?',
                'success_criteria' => [
                    'I can choose between decision, fixed repetition and conditional repetition.',
                    'I can justify why a given structure fits a problem.',
                    'I can move from task statement to code skeleton without guessing.',
                ],
                'reflection_prompt' => 'When you face a new task, which question should come first: “What syntax do I know?” or “What structure does the problem require?”',
            ],
            'extension' => [
                'driving_question' => 'How do I combine repetition and later decision making in a fuller scenario?',
                'success_criteria' => [
                    'I can accumulate data across multiple loop steps.',
                    'I can make a later decision based on a computed total.',
                    'I can explain how the loop and the final condition work together.',
                ],
                'reflection_prompt' => 'Why is the extension scenario stronger than isolated micro-tasks for showing whether the learner really understands control flow?',
            ],
        ],
    ],
    'functions-collections' => [
        'focus' => [
            'support' => [
                'driving_question' => 'How do functions and collections reduce confusion when a program starts holding more than one value?',
                'success_criteria' => [
                    'I can explain what a function parameter and return value do.',
                    'I can choose between a list and a dictionary for a simple scenario.',
                    'I can read a small abstraction without losing track of the stored values.',
                ],
                'reflection_prompt' => 'Which is easier for a beginner to misuse here: a function call, a list position or a dictionary key?',
            ],
            'application' => [
                'driving_question' => 'How do I decompose a practical problem into reusable steps and structured data?',
                'success_criteria' => [
                    'I can split a task into a function and the data it consumes.',
                    'I can store repeated values in a list.',
                    'I can use a dictionary when values are better accessed by labels.',
                ],
                'reflection_prompt' => 'What tells you that a repeated block of code should become a function instead of staying inline?',
            ],
            'extension' => [
                'driving_question' => 'How do I combine abstraction and structured storage in a more realistic learner-data scenario?',
                'success_criteria' => [
                    'I can design a function that transforms or summarizes a collection.',
                    'I can justify why a dictionary or list is the better primary structure.',
                    'I can describe how reusable logic makes later extension easier.',
                ],
                'reflection_prompt' => 'Which design choice matters more for future growth here: naming the function well or choosing the right collection type?',
            ],
        ],
    ],
    'modes' => [
        'support' => [
            'title' => 'Support Topic Session',
            'message' => 'This topic session slows the pace down on purpose. It first stabilizes core ideas, then targets misconceptions, and only after that returns to modeled application.',
            'teaching_intent' => 'Use concept recovery and misconception repair to rebuild confidence before asking for broader independent use.',
            'phase_order' => [
                [
                    'key' => 'orientation',
                    'title' => 'Orientation and Learning Goal',
                    'purpose' => 'Clarify what the learner should notice in this topic before any pressure to perform.',
                    'coach_note' => 'Keep the learner focused on one central distinction instead of many small details.',
                    'strategies' => ['theory_reinforcement'],
                ],
                [
                    'key' => 'repair',
                    'title' => 'Misconception Repair',
                    'purpose' => 'Address the most likely misunderstanding directly with slower explanation and error-focused examples.',
                    'coach_note' => 'Do not move forward until the learner can explain what was wrong in the failing pattern.',
                    'strategies' => ['adaptive_explanation'],
                ],
                [
                    'key' => 'model',
                    'title' => 'Modeled Re-entry',
                    'purpose' => 'Return to a complete example so the repaired concept is seen inside a full program or task.',
                    'coach_note' => 'Use the worked example to reconnect the repaired idea to normal task flow.',
                    'strategies' => ['worked_example'],
                ],
            ],
        ],
        'application' => [
            'title' => 'Application Topic Session',
            'message' => 'This topic session assumes the learner can move through theory quickly and benefit most from example-driven application and guided transfer.',
            'teaching_intent' => 'Lead with concrete modeling and guided use, treating theory as support rather than the main event.',
            'phase_order' => [
                [
                    'key' => 'orientation',
                    'title' => 'Task Framing',
                    'purpose' => 'Set the problem frame so the learner knows what the lesson is building toward.',
                    'coach_note' => 'Keep the goal practical and visible from the beginning.',
                    'strategies' => ['worked_example'],
                ],
                [
                    'key' => 'guided-use',
                    'title' => 'Guided Application',
                    'purpose' => 'Move quickly into using the idea with support, not just reading about it.',
                    'coach_note' => 'Prompt the learner to justify each step, not just imitate it.',
                    'strategies' => ['guided_practice'],
                ],
                [
                    'key' => 'concept-anchor',
                    'title' => 'Concept Anchor',
                    'purpose' => 'Revisit theory only where it helps explain or clean up the applied pattern.',
                    'coach_note' => 'Use theory here to consolidate, not to restart the lesson.',
                    'strategies' => ['theory_reinforcement'],
                ],
            ],
        ],
        'extension' => [
            'title' => 'Extension Topic Session',
            'message' => 'This topic session compresses routine explanation and shifts attention toward transfer, design choices and richer open-ended tasks.',
            'teaching_intent' => 'Preserve one clear model, then move quickly into challenge and transfer for learners already showing stable understanding.',
            'phase_order' => [
                [
                    'key' => 'model-refresh',
                    'title' => 'Fast Model Refresh',
                    'purpose' => 'Briefly reactivate the core pattern so the learner has a clean reference point before extension.',
                    'coach_note' => 'Do not over-explain what the learner already controls well.',
                    'strategies' => ['worked_example'],
                ],
                [
                    'key' => 'transfer',
                    'title' => 'Transfer and Challenge',
                    'purpose' => 'Push the learner into a richer task where the same idea must be adapted rather than repeated.',
                    'coach_note' => 'Use challenge to expose depth of understanding, not merely speed.',
                    'strategies' => ['challenge_extension'],
                ],
            ],
        ],
    ],
];
