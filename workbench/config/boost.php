<?php

declare(strict_types=1);

/*
 * Skills live in .agents/skills only; .claude/skills links to it. The excluded guidance is for apps, or for packages that only the tests use.
 */
return [
    'agents' => [
        'claude_code' => ['skills_path' => '.agents/skills'],
    ],
    'guidelines' => [
        'exclude' => ['deployments', 'folio/core', 'inertia-laravel/core', 'volt/core'],
    ],
    'skills' => [
        'exclude' => ['folio-routing', 'infer-conventions', 'mcp-development', 'pennant-development', 'volt-development'],
    ],
];
