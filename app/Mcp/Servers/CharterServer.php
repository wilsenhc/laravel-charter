<?php

declare(strict_types=1);

namespace App\Mcp\Servers;

use App\Mcp\Tools\BuildApplicationTool;
use Laravel\Mcp\Server;
use Laravel\Mcp\Server\Attributes\Instructions;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Attributes\Version;

#[Name('Charter for Laravel Builder')]
#[Version('1.0.0')]
#[Instructions('This server provides tools for scaffolding new Laravel applications. Use the build-application tool to generate a bash script that creates a new Laravel project with Lerd or Sail and your preferred services.')]
class CharterServer extends Server
{
    #[\Override]
    public int $defaultPaginationLength = 50;

    #[\Override]
    protected array $tools = [
        BuildApplicationTool::class,
    ];

    #[\Override]
    protected array $resources = [];

    #[\Override]
    protected array $prompts = [];
}
