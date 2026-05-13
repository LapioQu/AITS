<?php

declare(strict_types=1);

return [
    'py-basics-core-theory' => [
        'blocks' => [
            [
                'type' => 'objectives',
                'title' => 'Learning Objectives',
                'content' => '<ul><li>Distinguish Python text values from numeric values.</li><li>Recognize how assignment binds names to values.</li><li>Use <code>print()</code> and <code>input()</code> correctly in simple console scripts.</li></ul>',
            ],
            [
                'type' => 'key-ideas',
                'title' => 'Key Ideas Before Reading Code',
                'content' => '<p>Python syntax is intentionally readable. New learners should not just memorize commands; they should understand why clear names, indentation and explicit conversions make a program easier to reason about and debug.</p><ul><li>Variables are labels for values.</li><li><code>input()</code> returns text.</li><li>Numeric calculation requires numeric values.</li></ul>',
            ],
            [
                'type' => 'content',
                'title' => 'Core Theory',
                'content' => '<h2>Why Python starts with readable syntax</h2><p>Python was designed so that code can be read almost like structured prose. A Python statement usually occupies one line, blocks are defined by indentation, and names should describe intent clearly. This matters in education because students are not only learning what a computer executes; they are learning how to express an algorithm so another person can inspect it and understand it quickly.</p><h3>Variables and assignment</h3><p>A variable stores a reference to a value. In Python, assignment uses the equals sign. When you write <code>name = \'Arsenii\'</code>, Python binds the name <code>name</code> to a string object. A later statement can bind the same name to a different value, for example <code>name = \'Student\'</code>. This is why variables should be named by meaning, not by a temporary value.</p><h3>Core built-in types</h3><ul><li><strong>int</strong> stores whole numbers.</li><li><strong>float</strong> stores numbers with a fractional part.</li><li><strong>str</strong> stores text.</li><li><strong>bool</strong> stores logical values <code>True</code> and <code>False</code>.</li></ul><p>Type conversion is explicit when needed. For example, <code>int(\'7\')</code> turns a string into an integer, while <code>str(42)</code> produces text.</p><h3>Input and output</h3><p><code>print()</code> sends formatted output to the console. <code>input()</code> reads text entered by the user and always returns a string. Because of that, numeric input typically needs conversion before arithmetic is performed.</p><pre><code>name = input(\'Enter your name: \')\nage = int(input(\'Enter your age: \'))\nprint(f\'{name} will be {age + 1} next year.\')\n</code></pre><h3>What to watch carefully</h3><p>New learners often mix up numeric and textual values. The expression <code>\'2\' + \'3\'</code> concatenates text into <code>\'23\'</code>, while <code>2 + 3</code> produces the number <code>5</code>. Another common issue is forgetting that indentation is part of Python syntax. Consistent indentation helps the interpreter understand blocks and helps humans understand the logic.</p>',
            ],
            [
                'type' => 'guided-task',
                'title' => 'Guided Micro-Task',
                'content' => '<p>Take the expression <code>input() + input()</code> and decide whether it will join text or add numbers. Then rewrite it twice: once for text concatenation and once for integer addition.</p>',
            ],
            [
                'type' => 'reflection',
                'title' => 'Reflection Prompt',
                'content' => '<p>Which mistake is more dangerous for a beginner here: forgetting conversion or choosing poor variable names? Explain your answer in one sentence before moving to the lesson check.</p>',
            ],
        ],
        'fail' => [
            'target' => 'py-basics-adaptive-explanation',
            'title' => 'Reinforcement Route',
            'message' => 'If this lesson check is failed, the learner should revisit the targeted remediation lesson on type conversion and accidental string concatenation before moving on.',
        ],
        'success' => [
            'target' => 'py-basics-worked-example',
            'title' => 'Progression Route',
            'message' => 'After mastering the concept layer, the learner should move to the worked example and apply the theory to a complete console program.',
        ],
    ],
    'py-basics-worked-example' => [
        'blocks' => [
            [
                'type' => 'objectives',
                'title' => 'Learning Objectives',
                'content' => '<ul><li>Trace a short console program line by line.</li><li>Connect type conversion to arithmetic correctness.</li><li>Explain why intermediate variables improve readability.</li></ul>',
            ],
            [
                'type' => 'worked-path',
                'title' => 'Worked Path',
                'content' => '<p>This lesson shows one coherent program from input to output. The goal is not only to read the code, but to understand why each line exists and which data type each variable stores.</p><h3>Program</h3><pre><code>quantity = int(input(\'How many notebooks? \'))\nprice = float(input(\'Price of one notebook: \'))\ntotal = quantity * price\nprint(f\'Total cost: {total:.2f}\')\n</code></pre><ol><li><strong>quantity</strong> is converted to <code>int</code> because counting items naturally produces whole numbers.</li><li><strong>price</strong> is converted to <code>float</code> because prices commonly include decimals.</li><li><strong>total</strong> stores the multiplication result and makes the last line more readable.</li><li>The formatted string prints the answer in a clear user-facing form.</li></ol>',
            ],
            [
                'type' => 'common-errors',
                'title' => 'Typical Errors',
                'content' => '<ul><li>Forgetting <code>int()</code> or <code>float()</code> and then attempting arithmetic on strings.</li><li>Trying to concatenate text and numeric values directly in <code>print()</code>.</li><li>Using vague variable names such as <code>a</code> or <code>b</code>, which makes debugging slower.</li></ul>',
            ],
            [
                'type' => 'guided-task',
                'title' => 'Transfer Task',
                'content' => '<p>Extend the purchase calculator with a discount input. Decide first which values are text, which are numeric, and where the conversion must happen.</p>',
            ],
            [
                'type' => 'reflection',
                'title' => 'Reflection Prompt',
                'content' => '<p>If you removed the variable <code>total</code> and wrote the full multiplication inside <code>print()</code>, would the program still work? Why might it still be a worse teaching example?</p>',
            ],
        ],
        'fail' => [
            'target' => 'py-basics-core-theory',
            'title' => 'Concept Return',
            'message' => 'A failed check here means the learner should return to the theory block and stabilize the difference between text data, numeric data and formatted output.',
        ],
        'success' => [
            'target' => 'py-basics-challenge-extension',
            'title' => 'Applied Extension',
            'message' => 'A learner who passes this check can move to a richer task that reuses the same input and formatting concepts in a more open-ended program.',
        ],
    ],
    'py-basics-adaptive-explanation' => [
        'blocks' => [
            [
                'type' => 'objectives',
                'title' => 'Recovery Goal',
                'content' => '<ul><li>Repair misconceptions about string concatenation and arithmetic.</li><li>Identify where type conversion must happen in a failing script.</li><li>Use a debugging checklist rather than guessing.</li></ul>',
            ],
            [
                'type' => 'error-recovery',
                'title' => 'Error-Focused Explanation',
                'content' => '<h2>When the program looks right but still fails</h2><p>Students often understand the general idea of input and output but still produce wrong answers because they do not separate text data from numeric data. The key rule is simple: <code>input()</code> always returns text. If the program must calculate, the data should be converted first.</p><h3>Error pattern 1: accidental concatenation</h3><pre><code>x = input(\'First number: \')\ny = input(\'Second number: \')\nprint(x + y)\n</code></pre><p>If the student enters 2 and 3, the output becomes 23, not 5. Python is doing exactly what it was told: join two strings. The correction is to convert both values before addition.</p><pre><code>x = int(input(\'First number: \'))\ny = int(input(\'Second number: \'))\nprint(x + y)\n</code></pre><h3>Error pattern 2: conversion at the wrong stage</h3><p>Some learners try to calculate first and convert later. That preserves the wrong behavior. Conversion has to happen as soon as the input is read, or before the first arithmetic operation.</p>',
            ],
            [
                'type' => 'checklist',
                'title' => 'Recovery Checklist',
                'content' => '<ol><li>Underline which values are still text.</li><li>Mark the exact line where numeric computation begins.</li><li>Insert <code>int()</code> or <code>float()</code> before that line.</li><li>Test with one concrete numeric example and compare expected and actual output.</li></ol>',
            ],
            [
                'type' => 'guided-task',
                'title' => 'Repair Exercise',
                'content' => '<p>Take a broken script that prints <code>23</code> instead of <code>5</code>. Rewrite only the minimal lines needed to fix it. Do not redesign the whole program.</p>',
            ],
            [
                'type' => 'reflection',
                'title' => 'Reflection Prompt',
                'content' => '<p>Why is “convert as early as possible” a safer beginner rule than “convert only at the end”?</p>',
            ],
        ],
        'fail' => [
            'target' => 'py-basics-core-theory',
            'title' => 'Stabilization Route',
            'message' => 'If the learner still fails here, the system should route back to the concept layer rather than pushing forward into harder practice.',
        ],
        'success' => [
            'target' => 'py-basics-worked-example',
            'title' => 'Return to Application',
            'message' => 'Once the misconception is repaired, the learner should resume applied examples to confirm the fix in a complete program.',
        ],
    ],
    'py-basics-challenge-extension' => [
        'blocks' => [
            [
                'type' => 'objectives',
                'title' => 'Extension Goal',
                'content' => '<ul><li>Reuse the same core syntax in a richer data-entry task.</li><li>Choose appropriate variable names for multiple inputs.</li><li>Present output as a structured profile card.</li></ul>',
            ],
            [
                'type' => 'extension',
                'title' => 'Open-Ended Extension',
                'content' => '<h2>Extension task: build a reusable profile card</h2><p>Create a short script that asks for a learner\'s name, specialty, year of study and average score, then prints a formatted study profile card.</p><pre><code>name = input(\'Name: \')\nspecialty = input(\'Specialty: \')\nyear = int(input(\'Year: \'))\naverage = float(input(\'Average score: \'))\n\nprint(\'--- Student Profile ---\')\nprint(f\'Name: {name}\')\nprint(f\'Specialty: {specialty}\')\nprint(f\'Year: {year}\')\nprint(f\'Average score: {average:.2f}\')\n</code></pre><p>The task is harder because the learner must model several fields clearly, not just run one calculation.</p>',
            ],
            [
                'type' => 'design-note',
                'title' => 'Why This Is More Demanding',
                'content' => '<p>The challenge is not algorithmic complexity; it is disciplined modeling. The learner must decide which inputs remain text, which require conversion and how to format output consistently.</p>',
            ],
            [
                'type' => 'guided-task',
                'title' => 'Optional Upgrade',
                'content' => '<p>Add a boolean-like scholarship field and print an extra sentence depending on the learner’s result. This anticipates the next section on conditions.</p>',
            ],
            [
                'type' => 'reflection',
                'title' => 'Reflection Prompt',
                'content' => '<p>Which part of this extension still depends directly on the core theory from the first lesson, and which part is new?</p>',
            ],
        ],
        'fail' => [
            'target' => 'py-basics-worked-example',
            'title' => 'Back to Worked Example',
            'message' => 'If the extension check fails, the learner should step back to the worked example rather than continue with advanced open-ended work.',
        ],
        'success' => [
            'target' => 'py-basics-mastery-check',
            'title' => 'Section Checkpoint',
            'message' => 'A successful extension attempt suggests readiness for the section mastery checkpoint.',
        ],
    ],
    'conditions-loops-core-theory' => [
        'blocks' => [
            [
                'type' => 'objectives',
                'title' => 'Learning Objectives',
                'content' => '<ul><li>Choose between conditional execution and repetition.</li><li>Recognize when <code>for</code> and <code>while</code> are appropriate.</li><li>Read a simple control-flow program in plain language.</li></ul>',
            ],
            [
                'type' => 'key-ideas',
                'title' => 'Control-Flow Mindset',
                'content' => '<p>Before coding, ask two design questions: does the program need a decision, and does it need repetition? If it needs repetition, is the count known in advance or controlled by a condition?</p>',
            ],
            [
                'type' => 'content',
                'title' => 'Core Theory',
                'content' => '<h2>Control flow makes programs react and repeat</h2><p>A useful program does more than execute statements in a fixed order. It reacts to conditions and repeats actions while a pattern continues. Python supports this through conditional statements and loops.</p><h3>Conditional execution with if</h3><p>An <code>if</code> statement evaluates a condition. If the condition is true, the indented block runs. An optional <code>else</code> block handles the alternative path.</p><pre><code>score = int(input(\'Score: \'))\nif score >= 60:\n    print(\'Passed\')\nelse:\n    print(\'Needs more practice\')\n</code></pre><h3>Repetition with for</h3><p>A <code>for</code> loop is ideal when the number of iterations is known or when iterating through a sequence.</p><pre><code>for number in range(1, 6):\n    print(number)\n</code></pre><h3>Repetition with while</h3><p>A <code>while</code> loop is better when repetition depends on a changing condition rather than a fixed count.</p>',
            ],
            [
                'type' => 'guided-task',
                'title' => 'Decision Before Syntax',
                'content' => '<p>Take three short tasks and label them first as <em>decision</em>, <em>fixed repetition</em> or <em>conditional repetition</em> before writing any Python code.</p>',
            ],
            [
                'type' => 'reflection',
                'title' => 'Reflection Prompt',
                'content' => '<p>Why is it useful to classify the task structure first instead of jumping directly into code?</p>',
            ],
        ],
        'fail' => [
            'target' => 'conditions-loops-remediation',
            'title' => 'Remediation Route',
            'message' => 'If the learner fails the core theory check, the next branch should focus on structural mistakes such as wrong conditions and faulty loop control.',
        ],
        'success' => [
            'target' => 'conditions-loops-guided-practice',
            'title' => 'Practice Route',
            'message' => 'A learner who passes the core concept check should continue to guided practice and map problem statements to structures.',
        ],
    ],
    'conditions-loops-guided-practice' => [
        'blocks' => [
            [
                'type' => 'objectives',
                'title' => 'Practice Goal',
                'content' => '<ul><li>Turn natural-language tasks into control-flow choices.</li><li>Recognize which variable changes each loop iteration.</li><li>Distinguish the stopping condition from the success condition.</li></ul>',
            ],
            [
                'type' => 'guided-practice',
                'title' => 'Practice Cases',
                'content' => '<h2>Guided practice: decide first, code second</h2><h3>Task 1: Even or odd</h3><p>Input one integer and print whether it is even or odd. This requires a decision, so begin with an <code>if</code> statement.</p><pre><code>number = int(input(\'Number: \'))\nif number % 2 == 0:\n    print(\'Even\')\nelse:\n    print(\'Odd\')\n</code></pre><h3>Task 2: Print numbers from 1 to n</h3><p>This requires repetition with a known count, so use <code>for</code> and <code>range()</code>.</p><pre><code>n = int(input(\'n: \'))\nfor value in range(1, n + 1):\n    print(value)\n</code></pre><h3>Task 3: Password retries</h3><p>A user gets up to three attempts. This is repetition controlled by a condition and a counter. A <code>while</code> loop is a natural fit.</p>',
            ],
            [
                'type' => 'analysis',
                'title' => 'What to Notice',
                'content' => '<ul><li>Which values are constant and which values change?</li><li>Where does the program stop, and why?</li><li>Which condition is checked before the block runs?</li></ul>',
            ],
            [
                'type' => 'guided-task',
                'title' => 'Micro-Authoring Task',
                'content' => '<p>Write one sentence that explains why the password example is better modeled with <code>while</code> than with a simple <code>if</code>.</p>',
            ],
            [
                'type' => 'reflection',
                'title' => 'Reflection Prompt',
                'content' => '<p>Which of the three tasks would be hardest to explain to another student, and why?</p>',
            ],
        ],
        'fail' => [
            'target' => 'conditions-loops-core-theory',
            'title' => 'Return to Structure',
            'message' => 'If the learner cannot map tasks to control structures, the correct branch is back to the conceptual explanation, not forward.',
        ],
        'success' => [
            'target' => 'conditions-loops-extension',
            'title' => 'Challenge Route',
            'message' => 'A successful practice result should open the larger scenario that combines loops and later decision making.',
        ],
    ],
    'conditions-loops-remediation' => [
        'blocks' => [
            [
                'type' => 'objectives',
                'title' => 'Remediation Goal',
                'content' => '<ul><li>Fix structural control-flow errors.</li><li>Detect infinite-loop risks.</li><li>Separate assignment from comparison in conditions.</li></ul>',
            ],
            [
                'type' => 'error-recovery',
                'title' => 'Structural Recovery Notes',
                'content' => '<h2>Why control-flow errors happen</h2><p>Most mistakes in this topic are structural rather than conceptual. Learners often know the idea, but the block boundaries, stopping condition or counter update are wrong.</p><h3>Indentation errors</h3><p>In Python, the block after <code>if</code>, <code>for</code> or <code>while</code> must be indented consistently.</p><h3>Infinite loops</h3><p>If the loop condition never becomes false, the loop never stops. For example, a <code>while</code> loop that checks <code>attempts &lt; 3</code> must eventually increase <code>attempts</code>.</p><h3>Wrong comparison operator</h3><p>Learners sometimes use <code>=</code> instead of <code>==</code>. In Python, <code>=</code> assigns a value, while <code>==</code> compares two values.</p>',
            ],
            [
                'type' => 'checklist',
                'title' => 'Debugging Routine',
                'content' => '<ol><li>Read the condition out loud in plain language.</li><li>Write the starting values of the changing variables.</li><li>Trace one full pass manually.</li><li>Check whether the loop gets closer to termination.</li></ol>',
            ],
            [
                'type' => 'guided-task',
                'title' => 'Repair Exercise',
                'content' => '<p>Given a loop that never ends, identify the exact line that must change and state what new value or update should appear there.</p>',
            ],
            [
                'type' => 'reflection',
                'title' => 'Reflection Prompt',
                'content' => '<p>What is the difference between a program that is logically wrong and a program that never stops?</p>',
            ],
        ],
        'fail' => [
            'target' => 'conditions-loops-core-theory',
            'title' => 'Reset Route',
            'message' => 'A learner who still fails remediation should be reset to the theory block instead of accumulating more broken practice.',
        ],
        'success' => [
            'target' => 'conditions-loops-guided-practice',
            'title' => 'Back to Practice',
            'message' => 'Once the structural mistakes are repaired, the learner should return to guided practice to apply the corrected reasoning.',
        ],
    ],
    'conditions-loops-extension' => [
        'blocks' => [
            [
                'type' => 'objectives',
                'title' => 'Extension Goal',
                'content' => '<ul><li>Combine a loop with a later decision.</li><li>Track an accumulating value across several iterations.</li><li>Express a realistic study-related scenario in code.</li></ul>',
            ],
            [
                'type' => 'extension',
                'title' => 'Challenge Scenario',
                'content' => '<h2>Challenge task: study session tracker</h2><p>Create a script that asks how many study sessions a learner completed this week, then loops through each session, asking how many minutes it lasted. The program should calculate the total time and print whether the learner met a weekly goal of 300 minutes.</p><h3>Design hints</h3><ul><li>Use <code>for</code> if the number of sessions is known in advance.</li><li>Store the running total in a variable such as <code>total_minutes</code>.</li><li>Use an <code>if</code> statement after the loop to compare the total against the goal.</li></ul>',
            ],
            [
                'type' => 'design-note',
                'title' => 'Compositional Pattern',
                'content' => '<p>This is an important pattern: collect or accumulate information first, then make a final decision based on the result.</p>',
            ],
            [
                'type' => 'guided-task',
                'title' => 'Planning Prompt',
                'content' => '<p>List the variables you would need before writing code: one for the number of sessions, one for the current session minutes and one for the running total.</p>',
            ],
            [
                'type' => 'reflection',
                'title' => 'Reflection Prompt',
                'content' => '<p>Why does the decision belong after the loop rather than inside every iteration in this scenario?</p>',
            ],
        ],
        'fail' => [
            'target' => 'conditions-loops-guided-practice',
            'title' => 'Back to Guided Practice',
            'message' => 'If the extension is too difficult, the learner should step back to the guided practice lesson where control structures are mapped more explicitly.',
        ],
        'success' => [
            'target' => 'conditions-loops-mastery-check',
            'title' => 'Section Checkpoint',
            'message' => 'A learner who succeeds here is ready for the section mastery checkpoint.',
        ],
    ],
    'functions-collections-core-theory' => [
        'blocks' => [
            [
                'type' => 'objectives',
                'title' => 'Learning Objectives',
                'content' => '<ul><li>Understand why functions reduce repetition.</li><li>Choose between lists and dictionaries based on the access pattern.</li><li>Relate decomposition to clearer program structure.</li></ul>',
            ],
            [
                'type' => 'key-ideas',
                'title' => 'Abstraction Mindset',
                'content' => '<p>Functions are about reusable behavior. Collections are about reusable structure. A strong beginner learns not only syntax, but also when to package logic and when to group data.</p>',
            ],
            [
                'type' => 'content',
                'title' => 'Core Theory',
                'content' => '<h2>Functions reduce repetition in code design</h2><p>A function groups statements under a meaningful name. This allows a learner to write a piece of logic once and call it many times. A function can receive input through parameters and return a result with <code>return</code>.</p><pre><code>def square(number):\n    return number * number\n\nprint(square(5))\n</code></pre><h3>Lists</h3><p>A list stores an ordered collection of values. Lists are useful when many items share the same role, such as quiz scores, names or durations.</p><pre><code>scores = [78, 84, 91]\nprint(scores[0])\nscores.append(95)\n</code></pre><h3>Dictionaries</h3><p>A dictionary stores key-value pairs. Dictionaries are helpful when a value should be looked up by a label, for example a student\'s name, an assignment code or a topic identifier.</p>',
            ],
            [
                'type' => 'guided-task',
                'title' => 'Classification Task',
                'content' => '<p>Take three tiny problems and classify each one first: “needs a function”, “needs a list”, “needs a dictionary”, or “needs a combination”.</p>',
            ],
            [
                'type' => 'reflection',
                'title' => 'Reflection Prompt',
                'content' => '<p>Why is “ordered values” a different need from “values looked up by labels”?</p>',
            ],
        ],
        'fail' => [
            'target' => 'functions-collections-guided-practice',
            'title' => 'Practice Route',
            'message' => 'If the learner confuses abstractions, the system should route to guided practice where the choice is made explicit.',
        ],
        'success' => [
            'target' => 'functions-collections-worked-example',
            'title' => 'Worked Example Route',
            'message' => 'After understanding the conceptual distinctions, the learner should examine a concrete example that combines a function with a collection.',
        ],
    ],
    'functions-collections-worked-example' => [
        'blocks' => [
            [
                'type' => 'objectives',
                'title' => 'Learning Objectives',
                'content' => '<ul><li>Trace a function that operates on a list.</li><li>Explain why decomposition makes logic reusable.</li><li>Recognize a simple precondition problem such as an empty list.</li></ul>',
            ],
            [
                'type' => 'worked-path',
                'title' => 'Worked Example',
                'content' => '<h2>Worked example: average mark calculator</h2><p>Suppose a learner has several marks and wants a reusable function that computes the average. The natural decomposition is: keep the marks in a list, then pass the list to a function.</p><pre><code>def average(values):\n    return sum(values) / len(values)\n\nmarks = [88, 91, 79, 95]\nprint(average(marks))\n</code></pre><ol><li>The list keeps related values together.</li><li>The function separates calculation from data entry.</li><li>The same function can be reused for any other list of numeric values.</li></ol>',
            ],
            [
                'type' => 'common-errors',
                'title' => 'Robustness Warning',
                'content' => '<p>If the list is empty, <code>len(values)</code> is zero and division becomes invalid. This is a useful early example of a precondition: the input structure must contain at least one value.</p>',
            ],
            [
                'type' => 'guided-task',
                'title' => 'Transfer Task',
                'content' => '<p>Replace the marks with study durations or quiz scores and explain which parts of the function would stay unchanged.</p>',
            ],
            [
                'type' => 'reflection',
                'title' => 'Reflection Prompt',
                'content' => '<p>What is the benefit of changing the data while leaving the function logic the same?</p>',
            ],
        ],
        'fail' => [
            'target' => 'functions-collections-core-theory',
            'title' => 'Return to Core Theory',
            'message' => 'If the worked example still does not make sense, the learner should revisit the abstraction distinctions before continuing.',
        ],
        'success' => [
            'target' => 'functions-collections-extension',
            'title' => 'Open-Ended Route',
            'message' => 'A learner who masters the example can move to the larger gradebook scenario where several abstractions must be composed.',
        ],
    ],
    'functions-collections-guided-practice' => [
        'blocks' => [
            [
                'type' => 'objectives',
                'title' => 'Practice Goal',
                'content' => '<ul><li>Match a problem to the right abstraction.</li><li>Explain why a chosen structure is appropriate.</li><li>Combine function and container choices in one mini-design.</li></ul>',
            ],
            [
                'type' => 'guided-practice',
                'title' => 'Abstraction Practice',
                'content' => '<h2>Guided practice: choose the right abstraction</h2><p>Read each task and decide whether it mainly needs a function, a list, a dictionary or a combination.</p><h3>Task 1</h3><p>You need to reuse the same grade-calculation logic for several students. The key abstraction is a function.</p><h3>Task 2</h3><p>You need to store the scores of one learner in order and compute the maximum. The key abstraction is a list.</p><h3>Task 3</h3><p>You need to map course codes to course titles. The key abstraction is a dictionary.</p><h3>Combined task</h3><p>Store quiz scores in a list and write a function that returns the highest score. Then extend the task by creating a dictionary that stores several learners and their score lists.</p>',
            ],
            [
                'type' => 'analysis',
                'title' => 'What the Learner Should Notice',
                'content' => '<ul><li>Functions answer “what action is repeated?”</li><li>Lists answer “what ordered data must be stored?”</li><li>Dictionaries answer “what values must be looked up by label?”</li></ul>',
            ],
            [
                'type' => 'guided-task',
                'title' => 'Mini-Design Prompt',
                'content' => '<p>Write one sentence describing a task that needs both a dictionary and a function, but not necessarily a list.</p>',
            ],
            [
                'type' => 'reflection',
                'title' => 'Reflection Prompt',
                'content' => '<p>Which abstraction do you misuse most often when solving beginner programming tasks, and why?</p>',
            ],
        ],
        'fail' => [
            'target' => 'functions-collections-core-theory',
            'title' => 'Concept Return',
            'message' => 'If abstraction choice is still unstable, the learner should return to the concept lesson instead of moving into harder composition tasks.',
        ],
        'success' => [
            'target' => 'functions-collections-extension',
            'title' => 'Composition Route',
            'message' => 'A learner who succeeds here is ready for a scenario where abstractions must be combined in one design.',
        ],
    ],
    'functions-collections-extension' => [
        'blocks' => [
            [
                'type' => 'objectives',
                'title' => 'Extension Goal',
                'content' => '<ul><li>Compose dictionary, list and function abstractions together.</li><li>Model a tiny educational dataset.</li><li>Move closer to real learning analytics structures.</li></ul>',
            ],
            [
                'type' => 'extension',
                'title' => 'Gradebook Composition Task',
                'content' => '<h2>Challenge task: mini gradebook model</h2><p>Create a dictionary where each key is a student name and each value is a list of quiz scores. Then write a function that returns the average score for any named student.</p><pre><code>gradebook = {\n    \'Arsenii\': [90, 85, 94],\n    \'Olena\': [78, 81, 88]\n}\n\ndef average_for(student_name, book):\n    values = book[student_name]\n    return sum(values) / len(values)\n</code></pre><p>This extension moves the learner closer to realistic educational data handling: labelled entities, grouped values and reusable processing logic.</p>',
            ],
            [
                'type' => 'design-note',
                'title' => 'Why This Matters',
                'content' => '<p>At this point the learner is not only writing syntax; they are modeling a small data system. That is a major shift toward realistic programming practice.</p>',
            ],
            [
                'type' => 'guided-task',
                'title' => 'Planning Prompt',
                'content' => '<p>Add one more function that returns the highest score for a named learner. Decide first which value the function should accept and what it should return.</p>',
            ],
            [
                'type' => 'reflection',
                'title' => 'Reflection Prompt',
                'content' => '<p>Why is this gradebook task a better preparation for real software work than a single isolated arithmetic example?</p>',
            ],
        ],
        'fail' => [
            'target' => 'functions-collections-worked-example',
            'title' => 'Back to Worked Example',
            'message' => 'If the learner fails the composition task, the correct branch is back to the simpler worked example, not straight to the mastery checkpoint.',
        ],
        'success' => [
            'target' => 'functions-collections-mastery-check',
            'title' => 'Section Checkpoint',
            'message' => 'After successfully composing the abstractions, the learner is ready for the section mastery checkpoint.',
        ],
    ],
];

