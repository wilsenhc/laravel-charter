<script setup lang="ts">
import { computed, ref } from 'vue';
import { useI18n } from 'vue-i18n';
import type {
    AvailableAuthProvider,
    AvailableDatabaseDriver,
    AvailableJavascriptRuntime,
    AvailableLanguage,
    AvailablePhpVersion,
    AvailableService,
    AvailableStarterKit,
    AvailableTestingFramework,
} from '@/build';
import {
    availableAuthProviders,
    availableDatabaseDrivers,
    availableJavascriptRuntimes,
    availableLanguages,
    availablePhpVersions,
    availableStarterKits,
    availableTestingFrameworks,
    serviceLabel,
} from '@/build';
import CodeBlock from '@/components/CodeBlock.vue';
import InfoTooltip from '@/components/InfoTooltip.vue';
import {
    Accordion,
    AccordionContent,
    AccordionItem,
    AccordionTrigger,
} from '@/components/ui/accordion';
import { Alert, AlertDescription, AlertTitle } from '@/components/ui/alert';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Field, FieldError, FieldLabel } from '@/components/ui/field';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { Switch } from '@/components/ui/switch';
import { Tabs, TabsList, TabsTrigger } from '@/components/ui/tabs';

interface BuildApplicationPageProps {
    locale: string;
    url: string;
    presets?: {
        name?: string;
        language?: AvailableLanguage;
        services?: AvailableService[];
        frontend?: AvailableStarterKit;
        auth?: AvailableAuthProvider;
        testing?: AvailableTestingFramework;
        javascript?: AvailableJavascriptRuntime;
        php?: AvailablePhpVersion;
        database?: AvailableDatabaseDriver | 'none';
        teams?: boolean;
        boost?: boolean;
        devcontainer?: boolean;
        'no-node'?: boolean;
        'livewire-class-components'?: boolean;
        using?: string;
    };
}

const { t } = useI18n();
const props = defineProps<BuildApplicationPageProps>();

const isLocal = import.meta.env.DEV;

const preset = props.presets ?? {};

const appName = ref(preset.name ?? 'new-laravel');
const appNameError = ref('');
const selectedLanguage = ref<AvailableLanguage>(preset.language ?? 'php');
const isPhp = computed(() => selectedLanguage.value === 'php');

const onLanguageChange = (value: string | number) => {
    if (availableLanguages.includes(value as AvailableLanguage)) {
        selectedLanguage.value = value as AvailableLanguage;
    }
};
const selectedStarterKit = ref(preset.frontend ?? 'react');
const customStarterKitUrl = ref('');
const customStarterKitUrlError = ref('');
const selectedJavascriptRuntime = ref(preset.javascript ?? 'bun');
const selectedAuth = ref(preset.auth ?? 'laravel');
const selectedTesting = ref(preset.testing ?? 'pest');
const withTeams = ref(preset.teams ?? false);
const withBoost = ref(preset.boost ?? true);
const withDevcontainer = ref(preset.devcontainer ?? false);
const withNoNode = ref(preset['no-node'] ?? false);
const withLivewireClassComponents = ref(
    preset['livewire-class-components'] ?? false,
);
const selectedPhpVersion = ref<AvailablePhpVersion>(preset.php ?? '8.5');

const databaseServiceNames = ['mysql', 'mariadb', 'pgsql'] as const;

const isDatabaseService = (
    service: string,
): service is AvailableDatabaseDriver =>
    (databaseServiceNames as readonly string[]).includes(service);

const databaseLabels: Record<AvailableDatabaseDriver, string> = {
    mysql: 'MySQL',
    mariadb: 'MariaDB',
    pgsql: 'PostgreSQL',
    sqlite: 'SQLite',
    sqlsrv: 'SQL Server',
};

const databaseLabel = (driver: AvailableDatabaseDriver | 'none'): string =>
    driver === 'none' ? t('form.database_none') : databaseLabels[driver];

const presetServices = preset.services ?? [];
const presetDatabaseService = [...presetServices]
    .reverse()
    .find(isDatabaseService) as AvailableDatabaseDriver | undefined;

// The database is the single control for the primary driver; its Sail service
// follows it. Service chips hold everything else.
const selectedDatabase = ref<AvailableDatabaseDriver | 'none'>(
    preset.database ?? 'none',
);

if (selectedDatabase.value === 'none' && presetDatabaseService) {
    selectedDatabase.value = presetDatabaseService;
}

const selectedServices = ref<string[]>(
    presetServices.filter((service) => !isDatabaseService(service)),
);

if (isDatabaseService(selectedDatabase.value)) {
    selectedServices.value = [
        ...selectedServices.value,
        selectedDatabase.value,
    ];
}

const toggleService = (service: string) => {
    if (selectedServices.value.includes(service)) {
        selectedServices.value = selectedServices.value.filter(
            (s) => s !== service,
        );

        return;
    }

    selectedServices.value = [...selectedServices.value, service];
};

const onDatabaseChange = (value: unknown) => {
    selectedDatabase.value = (value ?? 'none') as
        AvailableDatabaseDriver | 'none';

    const servicesWithoutDatabase = selectedServices.value.filter(
        (service) => !isDatabaseService(service),
    );

    selectedServices.value = isDatabaseService(selectedDatabase.value)
        ? [...servicesWithoutDatabase, selectedDatabase.value]
        : servicesWithoutDatabase;
};

const validateAppName = () => {
    if (!appName.value) {
        appNameError.value = t('form_errors.name_required');

        return false;
    }

    if (!/^[a-zA-Z0-9_-]+$/.test(appName.value)) {
        appNameError.value = t('form_errors.name_invalid');

        return false;
    }

    appNameError.value = '';

    return true;
};

const validateCustomUrl = () => {
    if (!isPhp.value || selectedStarterKit.value !== 'custom') {
        customStarterKitUrlError.value = '';

        return true;
    }

    if (!customStarterKitUrl.value) {
        customStarterKitUrlError.value = t('form_errors.url_required');

        return false;
    }

    try {
        new URL(customStarterKitUrl.value);
        customStarterKitUrlError.value = '';

        return true;
    } catch {
        customStarterKitUrlError.value = t('form_errors.url_invalid');

        return false;
    }
};

const serviceGroups: {
    key: string;
    services: AvailableService[];
}[] = [
    { key: 'cache', services: ['redis', 'valkey', 'memcached'] },
    { key: 'search', services: ['meilisearch', 'typesense'] },
    { key: 'mail', services: ['mailpit', 'mailtrap-local'] },
    {
        key: 'other',
        services: ['mongodb', 'rustfs', 'rabbitmq', 'selenium', 'soketi'],
    },
];

const appNameIsValid = (value: string): boolean =>
    value.length > 0 && /^[a-zA-Z0-9_-]+$/.test(value);

const customUrlIsValid = (value: string): boolean => {
    if (!isPhp.value || selectedStarterKit.value !== 'custom') {
        return true;
    }

    if (!value) {
        return false;
    }

    try {
        new URL(value);

        return true;
    } catch {
        return false;
    }
};

const canCopy = computed(
    () =>
        appNameIsValid(appName.value) &&
        customUrlIsValid(customStarterKitUrl.value),
);

const laravelStarterKits = ['livewire', 'vue', 'react', 'svelte'];

const showTeams = computed(
    () =>
        isPhp.value &&
        laravelStarterKits.includes(selectedStarterKit.value) &&
        selectedAuth.value !== 'no-authentication',
);

const generatedUrl = computed(() => {
    const params = new URLSearchParams({
        name: appName.value,
        language: selectedLanguage.value,
        javascript: selectedJavascriptRuntime.value,
    });

    if (isPhp.value) {
        params.set('services', selectedServices.value.join(',') || 'none');
        params.set('frontend', selectedStarterKit.value);
        params.set('testing', selectedTesting.value);
        params.set('php', selectedPhpVersion.value);

        if (selectedStarterKit.value !== 'custom') {
            params.set('auth', selectedAuth.value);
        }

        if (
            selectedStarterKit.value === 'custom' &&
            customStarterKitUrl.value
        ) {
            params.set('using', customStarterKitUrl.value);
        }

        if (withTeams.value && showTeams.value) {
            params.set('teams', '1');
        }

        if (withBoost.value) {
            params.set('boost', '1');
        }

        if (withDevcontainer.value) {
            params.set('devcontainer', '1');
        }

        if (withNoNode.value) {
            params.set('no-node', '1');
        }

        if (
            selectedStarterKit.value === 'livewire' &&
            withLivewireClassComponents.value
        ) {
            params.set('livewire-class-components', '1');
        }

        if (selectedDatabase.value !== 'none') {
            params.set('database', selectedDatabase.value);
        }
    }

    return `${props.url}/application/build?${params.toString()}`;
});

const commands = computed(() => ({
    curl: `curl -fsSL '${generatedUrl.value}' | bash`,
    wget: `wget -qO- '${generatedUrl.value}' | bash`,
}));

const commandSummary = computed(() => {
    if (!isPhp.value) {
        return [selectedLanguage.value, selectedJavascriptRuntime.value];
    }

    return [
        `php ${selectedPhpVersion.value}`,
        selectedStarterKit.value,
        ...(selectedStarterKit.value !== 'custom' &&
        selectedAuth.value !== 'laravel'
            ? [selectedAuth.value]
            : []),
        selectedTesting.value,
        selectedJavascriptRuntime.value,
        ...(selectedDatabase.value !== 'none' ? [selectedDatabase.value] : []),
        ...selectedServices.value
            .filter((service) => !isDatabaseService(service))
            .map(serviceLabel),
        ...(withBoost.value ? ['boost'] : []),
        ...(withTeams.value && showTeams.value ? ['teams'] : []),
        ...(withDevcontainer.value ? ['devcontainer'] : []),
        ...(withNoNode.value && selectedStarterKit.value === 'custom'
            ? ['no-node']
            : []),
    ];
});

const faqItems = computed(() => {
    const items = [];
    const indexes = isPhp.value ? [0, 1, 2, 3, 4, 5, 6, 7] : [0, 1, 6, 7];

    for (const i of indexes) {
        items.push({
            value: `faq-${i}`,
            question: t(`faq.q${i}`),
            answer: t(`faq.a${i}`),
        });
    }

    return items;
});
</script>

<template>
    <main class="mx-auto w-full max-w-5xl px-5 py-7">
        <section class="mb-6">
            <h1
                class="max-w-[32ch] text-[1.75rem] leading-[1.1] font-bold tracking-[-0.03em]"
            >
                {{ t('hero.application.title') }}
            </h1>
            <p
                class="mt-2.5 max-w-prose text-sm leading-normal text-muted-foreground"
            >
                {{ t('hero.application.description') }}
            </p>
        </section>

        <div class="space-y-6">
            <div>
                <CodeBlock
                    :commands="commands"
                    :disabled="!canCopy"
                    :summary="commandSummary"
                />
                <p class="mt-2 text-xs text-muted-foreground">
                    {{ t('code_block.updates_hint') }}
                </p>
                <p v-if="isLocal" class="mt-1 text-xs text-muted-foreground">
                    <span>{{ t('debug.label') }}</span>
                    <a
                        :href="generatedUrl"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="ml-1 break-all text-foreground underline underline-offset-4"
                        >{{ t('debug.open_url') }}</a
                    >
                </p>
            </div>

            <Card>
                <CardHeader class="border-b">
                    <CardTitle>{{ t('form.application_section') }}</CardTitle>
                </CardHeader>
                <CardContent class="space-y-5">
                    <div class="space-y-2">
                        <p class="text-sm font-medium">
                            {{ t('form.language') }}
                        </p>
                        <Tabs
                            :model-value="selectedLanguage"
                            @update:model-value="onLanguageChange"
                        >
                            <TabsList
                                class="w-full sm:w-96"
                                :aria-label="t('form.language')"
                            >
                                <TabsTrigger
                                    v-for="language in availableLanguages"
                                    :key="language"
                                    :value="language"
                                    class="min-h-11 flex-1 sm:min-h-7 data-active:bg-primary data-active:text-primary-foreground dark:data-active:bg-primary dark:data-active:text-primary-foreground"
                                >
                                    {{ t(`form.languages.${language}`) }}
                                </TabsTrigger>
                            </TabsList>
                        </Tabs>
                    </div>

                    <div class="grid grid-cols-1 gap-5 sm:grid-cols-[1fr_auto]">
                        <Field :data-invalid="!!appNameError">
                            <FieldLabel for="app-name">{{
                                t('form.application_name')
                            }}</FieldLabel>
                            <Input
                                id="app-name"
                                v-model="appName"
                                :aria-invalid="!!appNameError"
                                :aria-describedby="
                                    appNameError ? 'app-name-error' : undefined
                                "
                                @blur="validateAppName"
                            />
                            <FieldError
                                v-if="appNameError"
                                id="app-name-error"
                                >{{ appNameError }}</FieldError
                            >
                        </Field>
                        <Field v-if="isPhp">
                            <FieldLabel for="php-version">{{
                                t('form.php_version')
                            }}</FieldLabel>
                            <Select v-model="selectedPhpVersion">
                                <SelectTrigger id="php-version" class="w-28">
                                    <SelectValue placeholder="PHP">
                                        {{ selectedPhpVersion }}
                                    </SelectValue>
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectItem
                                        v-for="version in availablePhpVersions"
                                        :key="version"
                                        :value="version"
                                    >
                                        {{ version }}
                                    </SelectItem>
                                </SelectContent>
                            </Select>
                        </Field>
                    </div>

                    <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                        <Field v-if="isPhp">
                            <FieldLabel for="starter-kit">{{
                                t('form.starter_kit')
                            }}</FieldLabel>
                            <Select v-model="selectedStarterKit">
                                <SelectTrigger id="starter-kit" class="w-full">
                                    <SelectValue
                                        :placeholder="
                                            t('form.select_starter_kit')
                                        "
                                    >
                                        {{ selectedStarterKit }}
                                    </SelectValue>
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectItem
                                        v-for="kit in availableStarterKits"
                                        :key="kit"
                                        :value="kit"
                                    >
                                        {{ kit }}
                                    </SelectItem>
                                </SelectContent>
                            </Select>
                        </Field>

                        <Field v-if="isPhp && selectedStarterKit !== 'custom'">
                            <FieldLabel for="auth">{{
                                t('form.auth_provider')
                            }}</FieldLabel>
                            <Select v-model="selectedAuth">
                                <SelectTrigger id="auth" class="w-full">
                                    <SelectValue
                                        :placeholder="
                                            t('form.select_auth_provider')
                                        "
                                    >
                                        {{ selectedAuth }}
                                    </SelectValue>
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectItem
                                        v-for="provider in availableAuthProviders"
                                        :key="provider"
                                        :value="provider"
                                    >
                                        {{ provider }}
                                    </SelectItem>
                                </SelectContent>
                            </Select>
                        </Field>

                        <Field
                            v-if="isPhp && selectedStarterKit === 'custom'"
                            class="sm:col-span-2"
                            :data-invalid="!!customStarterKitUrlError"
                        >
                            <FieldLabel for="custom-url">{{
                                t('form.custom_starter_kit_url')
                            }}</FieldLabel>
                            <Input
                                id="custom-url"
                                v-model="customStarterKitUrl"
                                :aria-invalid="!!customStarterKitUrlError"
                                :aria-describedby="
                                    customStarterKitUrlError
                                        ? 'custom-url-error'
                                        : undefined
                                "
                                @blur="validateCustomUrl"
                            />
                            <FieldError
                                v-if="customStarterKitUrlError"
                                id="custom-url-error"
                                >{{ customStarterKitUrlError }}</FieldError
                            >
                        </Field>

                        <Field>
                            <FieldLabel for="js-runtime">{{
                                t('form.javascript_runtime')
                            }}</FieldLabel>
                            <Select v-model="selectedJavascriptRuntime">
                                <SelectTrigger id="js-runtime" class="w-full">
                                    <SelectValue
                                        :placeholder="t('form.select_runtime')"
                                    >
                                        {{ selectedJavascriptRuntime }}
                                    </SelectValue>
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectItem
                                        v-for="runtime in availableJavascriptRuntimes"
                                        :key="runtime"
                                        :value="runtime"
                                    >
                                        {{ runtime }}
                                    </SelectItem>
                                </SelectContent>
                            </Select>
                        </Field>

                        <Field v-if="isPhp">
                            <FieldLabel for="testing">{{
                                t('form.testing_framework')
                            }}</FieldLabel>
                            <Select v-model="selectedTesting">
                                <SelectTrigger id="testing" class="w-full">
                                    <SelectValue
                                        :placeholder="
                                            t('form.select_framework')
                                        "
                                    >
                                        {{ selectedTesting }}
                                    </SelectValue>
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectItem
                                        v-for="framework in availableTestingFrameworks"
                                        :key="framework"
                                        :value="framework"
                                    >
                                        {{ framework }}
                                    </SelectItem>
                                </SelectContent>
                            </Select>
                        </Field>
                    </div>

                    <Alert v-if="!isPhp">
                        <AlertTitle>{{ t('language_alert.title') }}</AlertTitle>
                        <AlertDescription>
                            {{ t('language_alert.description') }}
                        </AlertDescription>
                    </Alert>

                    <Alert v-if="isPhp && selectedStarterKit === 'custom'">
                        <AlertTitle>{{
                            t('custom_kit_alert.title')
                        }}</AlertTitle>
                        <AlertDescription>
                            {{
                                t('custom_kit_alert.description', {
                                    link: '\x00',
                                }).split('\x00')[0]
                            }}
                            <a
                                href="https://github.com/tnylea/laravel-new"
                                target="_blank"
                                rel="noopener noreferrer"
                                class="font-medium text-foreground underline underline-offset-4"
                                >github.com/tnylea/laravel-new</a
                            >{{
                                t('custom_kit_alert.description', {
                                    link: '\x00',
                                }).split('\x00')[1]
                            }}
                        </AlertDescription>
                    </Alert>
                </CardContent>
            </Card>

            <Card v-if="isPhp">
                <CardHeader
                    class="flex flex-row flex-wrap items-baseline justify-between gap-2 border-b"
                >
                    <CardTitle>{{ t('form.services') }}</CardTitle>
                    <span class="text-xs text-muted-foreground">{{
                        t('form.services_legend')
                    }}</span>
                </CardHeader>
                <CardContent class="space-y-5">
                    <Field>
                        <div class="flex items-center gap-2">
                            <Label for="database-driver">{{
                                t('form.database_driver')
                            }}</Label>
                            <InfoTooltip
                                :label="t('tooltips.database_driver_label')"
                                :tooltip="t('tooltips.database_driver')"
                            />
                        </div>
                        <Select
                            :model-value="selectedDatabase"
                            @update:model-value="onDatabaseChange"
                        >
                            <SelectTrigger id="database-driver" class="w-full">
                                <SelectValue
                                    :placeholder="t('form.select_database')"
                                >
                                    {{ databaseLabel(selectedDatabase) }}
                                </SelectValue>
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem value="none">
                                    {{ t('form.database_none') }}
                                </SelectItem>
                                <SelectItem
                                    v-for="driver in availableDatabaseDrivers"
                                    :key="driver"
                                    :value="driver"
                                >
                                    {{ databaseLabel(driver) }}
                                </SelectItem>
                            </SelectContent>
                        </Select>
                        <p class="text-xs text-muted-foreground">
                            {{ t('form.database_hint') }}
                        </p>
                    </Field>

                    <div
                        role="group"
                        aria-labelledby="services-label"
                        class="space-y-3 sm:space-y-2"
                    >
                        <span id="services-label" class="sr-only">{{
                            t('form.services')
                        }}</span>
                        <div v-for="group in serviceGroups" :key="group.key">
                            <p
                                class="mb-1.5 text-xs font-medium text-muted-foreground sm:mb-1"
                            >
                                {{ t(`form.service_groups.${group.key}`) }}
                            </p>
                            <div class="flex flex-wrap gap-2">
                                <button
                                    v-for="service in group.services"
                                    :key="service"
                                    type="button"
                                    :aria-pressed="
                                        selectedServices.includes(service)
                                    "
                                    class="inline-flex min-h-11 items-center gap-1.5 rounded-md border px-3 text-sm font-medium transition-colors outline-none select-none focus-visible:ring-3 focus-visible:ring-ring/50 sm:min-h-8"
                                    :class="
                                        selectedServices.includes(service)
                                            ? 'border-primary bg-primary text-primary-foreground hover:bg-primary/90'
                                            : 'border-border bg-background text-foreground hover:bg-muted'
                                    "
                                    @click="toggleService(service)"
                                >
                                    <span
                                        class="text-xs tabular-nums opacity-70"
                                        >[{{
                                            selectedServices.includes(service)
                                                ? 'x'
                                                : ' '
                                        }}]</span
                                    >{{ serviceLabel(service) }}
                                </button>
                            </div>
                        </div>
                    </div>
                </CardContent>
            </Card>

            <Card v-if="isPhp">
                <CardHeader class="border-b">
                    <CardTitle>{{ t('form.options_section') }}</CardTitle>
                </CardHeader>
                <CardContent class="divide-y">
                    <div
                        v-if="selectedStarterKit === 'livewire'"
                        class="flex min-h-11 items-center justify-between gap-4 py-1"
                    >
                        <span class="flex items-center gap-1.5">
                            <Label for="livewire-class-components">{{
                                t('form.use_class_components')
                            }}</Label>
                            <InfoTooltip
                                :label="
                                    t(
                                        'tooltips.livewire_class_components_label',
                                    )
                                "
                                :tooltip="
                                    t('tooltips.livewire_class_components')
                                "
                            />
                        </span>
                        <Switch
                            id="livewire-class-components"
                            v-model="withLivewireClassComponents"
                        />
                    </div>

                    <div
                        class="flex min-h-11 items-center justify-between gap-2"
                    >
                        <Label for="boost">{{ t('form.laravel_boost') }}</Label>
                        <Switch id="boost" v-model="withBoost" />
                    </div>

                    <div
                        v-if="showTeams"
                        class="flex min-h-11 items-center justify-between gap-2"
                    >
                        <span class="flex items-center gap-1.5">
                            <Label for="teams">{{ t('form.teams') }}</Label>
                            <InfoTooltip
                                :label="t('tooltips.teams_label')"
                                :tooltip="t('tooltips.teams')"
                            />
                        </span>
                        <Switch id="teams" v-model="withTeams" />
                    </div>

                    <div
                        class="flex min-h-11 items-center justify-between gap-2"
                    >
                        <span class="flex items-center gap-1.5">
                            <Label for="devcontainer">{{
                                t('form.devcontainer')
                            }}</Label>
                            <InfoTooltip
                                :label="t('tooltips.devcontainer_label')"
                                :tooltip="t('tooltips.devcontainer')"
                            />
                        </span>
                        <Switch id="devcontainer" v-model="withDevcontainer" />
                    </div>

                    <div
                        v-if="selectedStarterKit === 'custom'"
                        class="flex min-h-11 items-center justify-between gap-2"
                    >
                        <span class="flex items-center gap-1.5">
                            <Label for="no-node">{{
                                t('form.skip_node')
                            }}</Label>
                            <InfoTooltip
                                :label="t('tooltips.skip_node_label')"
                                :tooltip="t('tooltips.skip_node')"
                            />
                        </span>
                        <Switch id="no-node" v-model="withNoNode" />
                    </div>
                </CardContent>
            </Card>
        </div>

        <Card class="mt-6">
            <CardContent class="space-y-4">
                <h2 class="text-lg font-semibold tracking-tight">
                    {{ t('faq.title') }}
                </h2>
                <Accordion type="single" collapsible>
                    <AccordionItem
                        v-for="item in faqItems"
                        :key="item.value"
                        :value="item.value"
                    >
                        <AccordionTrigger>{{ item.question }}</AccordionTrigger>
                        <AccordionContent>
                            <template v-if="item.value === 'faq-2'">
                                {{ t('faq.a2') }}
                                <a
                                    href="https://github.com/tnylea/laravel-new"
                                    target="_blank"
                                    rel="noopener noreferrer"
                                    class="font-medium text-foreground underline underline-offset-4"
                                    >{{ t('faq.a2_url') }}</a
                                >
                                {{ t('faq.a2_suffix') }}
                            </template>
                            <template v-else>
                                {{ item.answer }}
                            </template>
                        </AccordionContent>
                    </AccordionItem>
                </Accordion>
            </CardContent>
        </Card>
    </main>
</template>
