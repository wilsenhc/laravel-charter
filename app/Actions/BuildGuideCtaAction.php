<?php

declare(strict_types=1);

namespace App\Actions;

use App\Enums\BuildOptions;
use App\Models\Guide;

class BuildGuideCtaAction
{
    /**
     * Build the preselected builder link from the guide's curated parameters.
     * Values are validated against BuildOptions first, so an edited seed can
     * never produce a link with unsupported options.
     *
     * @return array{type: 'application', href: string}
     */
    public function __invoke(Guide $guide, string $locale): array
    {
        $builderParams = $guide->builder_params ?? [];

        $presets = BuildOptions::applicationPreset($builderParams);

        $query = [
            'name' => $guide->app_name,
        ];

        if (! empty($presets['services'])) {
            $query['services'] = implode(',', $presets['services']);
        }

        foreach (['environment', 'language', 'frontend', 'auth', 'testing', 'javascript', 'php', 'database'] as $key) {
            if (isset($presets[$key])) {
                $query[$key] = $presets[$key];
            }
        }

        foreach (['teams', 'boost', 'devcontainer', 'no-node', 'livewire-class-components'] as $flag) {
            if (! empty($presets[$flag])) {
                $query[$flag] = '1';
            }
        }

        if (isset($presets['using'])) {
            $query['using'] = $presets['using'];
        }

        return [
            'type' => 'application',
            'href' => '/'.$locale.'/application?'.http_build_query($query),
        ];
    }
}
