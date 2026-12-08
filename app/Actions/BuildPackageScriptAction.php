<?php

declare(strict_types=1);

namespace App\Actions;

use App\Enums\BuildOptions;
use Illuminate\Support\Facades\Blade;

class BuildPackageScriptAction
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function __invoke(array $data): string
    {
        $name = (string) $data['name'];
        $php = $data['php'] ?? '8.5';
        $features = $data['features'] ?? [];
        $features = is_array($features) ? $features : [];

        $featureFlags = implode(' ', array_map(
            static fn (string $feature): string => "--{$feature}",
            array_values(array_intersect($features, BuildOptions::AVAILABLE_PACKAGE_FEATURES->values())),
        ));

        return Blade::render(
            (string) file_get_contents(resource_path('stubs/build-package.sh')),
            [
                'name' => $name,
                'nameArg' => $this->quote($name),
                'featureFlags' => $featureFlags,
                'authorNameArg' => $this->optionalQuote($data['author_name'] ?? null),
                'authorEmailArg' => $this->optionalQuote($data['author_email'] ?? null),
                'packageNameArg' => $this->optionalQuote($data['package_name'] ?? null),
                'packageNameHumanArg' => $this->optionalQuote($data['package_name_human'] ?? null),
                'packageDescriptionArg' => $this->optionalQuote($data['package_description'] ?? null),
                'vendorNamespaceArg' => $this->optionalQuote($data['vendor_namespace'] ?? null),
                'classNameArg' => $this->optionalQuote($data['class_name'] ?? null),
                'php' => $php,
            ],
        );
    }

    private function optionalQuote(mixed $value): ?string
    {
        return is_string($value) && $value !== '' ? $this->quote($value) : null;
    }

    /**
     * Quote a value for a double-quoted POSIX shell argument, preserving
     * non-ASCII bytes.
     */
    private function quote(string $value): string
    {
        $value = str_replace("\0", '', $value);

        return '"'.str_replace(
            ['\\', '"', '$', '`'],
            ['\\\\', '\\"', '\\$', '\\`'],
            $value,
        ).'"';
    }
}
