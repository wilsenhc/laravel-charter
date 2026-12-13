<script setup lang="ts">
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import { useI18n } from 'vue-i18n';
import type {
    AvailableAuthProvider,
    AvailableDatabaseDriver,
    AvailableEnvironment,
    AvailableJavascriptRuntime,
    AvailableLanguage,
    AvailablePhpVersion,
    AvailableService,
    AvailableStarterKit,
    AvailableTestingFramework,
} from '@/build';
import {
    availableAuthProviders,
    availableEnvironments,
    availableJavascriptRuntimes,
    availableStarterKits,
    availableTestingFrameworks,
    databaseLabels,
    defaultEnvironment,
    environmentLabels,
    environmentOptions,
    environmentSummaries,
    serviceGroups as serviceGroupsByEnvironment,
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
        environment?: AvailableEnvironment;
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
        'livewire-class-components'?: boolean;
        using?: string;
    };
}

const { t } = useI18n();
const props = defineProps<BuildApplicationPageProps>();

const isLocal = import.meta.env.DEV;

const preset = props.presets ?? {};

const selectedEnvironment = ref<AvailableEnvironment>(
    preset.environment ?? defaultEnvironment,
);

// Bumped on every environment switch so keyed stages re-enter and the
// command panel replays its wipe.
const swapTick = ref(0);

const environmentOptionsFor = computed(
    () => environmentOptions[selectedEnvironment.value],
);
const availableLanguages = computed(
    () => environmentOptionsFor.value.languages,
);
const availablePhpVersions = computed(
    () => environmentOptionsFor.value.phpVersions,
);
const availableDatabaseDrivers = computed(
    () => environmentOptionsFor.value.databaseDrivers,
);
const availableServices = computed(() => environmentOptionsFor.value.services);

const appName = ref(preset.name ?? 'new-laravel');
const appNameError = ref('');
const selectedLanguage = ref<AvailableLanguage>(preset.language ?? 'php');
const isPhp = computed(() => selectedLanguage.value === 'php');

// Sail's Rust and Go installers take no services or database; Lerd's
// host-proxy setup does, so only hide them for Sail.
const showServices = computed(
    () => isPhp.value || selectedEnvironment.value === 'lerd',
);

const onLanguageChange = (value: string | number) => {
    if (availableLanguages.value.includes(value as AvailableLanguage)) {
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
const withLivewireClassComponents = ref(
    preset['livewire-class-components'] ?? false,
);
const selectedPhpVersion = ref<AvailablePhpVersion>(preset.php ?? '8.5');

const isDatabaseService = (
    service: string,
): service is AvailableDatabaseDriver =>
    (availableDatabaseDrivers.value as readonly string[]).includes(service);

const databaseLabel = (driver: AvailableDatabaseDriver | 'none'): string =>
    driver === 'none' ? t('form.database_none') : databaseLabels[driver];

const presetServices = preset.services ?? [];
const presetDatabaseService = [...presetServices]
    .reverse()
    .find(isDatabaseService) as AvailableDatabaseDriver | undefined;

// The database is the single control for the primary driver; its Lerd service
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

    selectedServices.value = selectedServices.value.filter(
        (service) => !isDatabaseService(service),
    );
};

// Prune services the moment they stop being shown, so a hidden selection
// never leaks into the generated URL.
watch(
    [selectedEnvironment, selectedLanguage],
    () => {
        if (selectedEnvironment.value === 'sail' && !isPhp.value) {
            selectedServices.value = [];
            selectedDatabase.value = 'none';
        }
    },
    { immediate: true },
);

const onEnvironmentChange = (value: unknown) => {
    const environment = value as AvailableEnvironment;

    if (!availableEnvironments.includes(environment)) {
        return;
    }

    selectedEnvironment.value = environment;

    const options = environmentOptions[environment];

    if (
        !(options.languages as readonly string[]).includes(
            selectedLanguage.value,
        )
    ) {
        selectedLanguage.value = options.languages[0] as AvailableLanguage;
    }

    if (
        !(options.phpVersions as readonly string[]).includes(
            selectedPhpVersion.value,
        )
    ) {
        selectedPhpVersion.value = options
            .phpVersions[0] as AvailablePhpVersion;
    }

    if (
        selectedDatabase.value !== 'none' &&
        !(options.databaseDrivers as readonly string[]).includes(
            selectedDatabase.value,
        )
    ) {
        selectedDatabase.value = 'none';
    }

    selectedServices.value = selectedServices.value.filter((service) =>
        (options.services as readonly string[]).includes(service),
    );

    if (environment !== 'sail') {
        withDevcontainer.value = false;
    }

    swapTick.value += 1;
};

const onEnvironmentKey = (event: KeyboardEvent) => {
    if (event.metaKey || event.ctrlKey || event.altKey) {
        return;
    }

    const target = event.target as HTMLElement | null;

    if (
        target &&
        (['INPUT', 'TEXTAREA', 'SELECT'].includes(target.tagName) ||
            target.isContentEditable)
    ) {
        return;
    }

    const environment = availableEnvironments[Number(event.key) - 1];

    if (environment) {
        onEnvironmentChange(environment);
    }
};

const onEnvironmentArrow = (event: KeyboardEvent) => {
    const current = availableEnvironments.indexOf(selectedEnvironment.value);
    const step = ['ArrowRight', 'ArrowDown'].includes(event.key) ? 1 : -1;
    const next =
        (current + step + availableEnvironments.length) %
        availableEnvironments.length;

    onEnvironmentChange(availableEnvironments[next]);
};

onMounted(() => window.addEventListener('keydown', onEnvironmentKey));
onBeforeUnmount(() => window.removeEventListener('keydown', onEnvironmentKey));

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

const serviceGroups = computed(() =>
    Object.entries(
        serviceGroupsByEnvironment[selectedEnvironment.value] as Record<
            string,
            readonly string[]
        >,
    )
        .map(([key, services]) => ({
            key,
            services: services.filter((service) =>
                (availableServices.value as readonly string[]).includes(
                    service,
                ),
            ),
        }))
        .filter((group) => group.services.length > 0),
);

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
        environment: selectedEnvironment.value,
        name: appName.value,
        language: selectedLanguage.value,
        javascript: selectedJavascriptRuntime.value,
    });

    if (showServices.value) {
        params.set('services', selectedServices.value.join(',') || 'none');

        if (selectedDatabase.value !== 'none') {
            params.set('database', selectedDatabase.value);
        }
    }

    if (isPhp.value) {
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

        if (withDevcontainer.value && selectedEnvironment.value === 'sail') {
            params.set('devcontainer', '1');
        }

        if (
            selectedStarterKit.value === 'livewire' &&
            withLivewireClassComponents.value
        ) {
            params.set('livewire-class-components', '1');
        }
    }

    return `${props.url}/application/build?${params.toString()}`;
});

const commands = computed(() => ({
    curl: `curl -fsSL '${generatedUrl.value}' | bash`,
    wget: `wget -qO- '${generatedUrl.value}' | bash`,
}));

const commandSummary = computed(() => {
    const services = selectedServices.value
        .filter((service) => !isDatabaseService(service))
        .map(serviceLabel);
    const database =
        selectedDatabase.value !== 'none'
            ? [databaseLabel(selectedDatabase.value)]
            : [];

    if (!isPhp.value) {
        return [
            selectedLanguage.value,
            selectedJavascriptRuntime.value,
            ...database,
            ...services,
        ];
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
        ...database,
        ...services,
        ...(withBoost.value ? ['boost'] : []),
        ...(withTeams.value && showTeams.value ? ['teams'] : []),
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
                class="mt-2.5 max-w-4xl text-sm leading-normal text-muted-foreground"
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
                    :tick="swapTick"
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
                    <Field>
                        <FieldLabel>{{ t('form.environment') }}</FieldLabel>
                        <div
                            role="radiogroup"
                            :aria-label="t('form.environment')"
                            class="grid grid-cols-2 gap-2 sm:max-w-md"
                            @keydown.left.prevent="onEnvironmentArrow"
                            @keydown.right.prevent="onEnvironmentArrow"
                            @keydown.up.prevent="onEnvironmentArrow"
                            @keydown.down.prevent="onEnvironmentArrow"
                        >
                            <button
                                v-for="(
                                    environment, index
                                ) in availableEnvironments"
                                :key="environment"
                                type="button"
                                role="radio"
                                :aria-checked="
                                    selectedEnvironment === environment
                                "
                                :aria-keyshortcuts="String(index + 1)"
                                :tabindex="
                                    selectedEnvironment === environment ? 0 : -1
                                "
                                class="flex min-h-11 flex-col items-start gap-0.5 rounded-sm border px-3 py-2 text-left transition-colors outline-none focus-visible:ring-3 focus-visible:ring-ring/50"
                                :class="
                                    selectedEnvironment === environment
                                        ? 'border-primary bg-primary text-primary-foreground'
                                        : 'border-border bg-background text-foreground hover:bg-muted'
                                "
                                @click="onEnvironmentChange(environment)"
                            >
                                <span
                                    class="flex w-full items-center justify-between gap-2 text-sm font-medium"
                                >
                                    <span>{{
                                        environmentLabels[environment]
                                    }}</span>
                                    <span
                                        class="text-xs tabular-nums opacity-70"
                                        aria-hidden="true"
                                        >[{{
                                            selectedEnvironment === environment
                                                ? 'x'
                                                : ' '
                                        }}]</span
                                    >
                                </span>
                                <span
                                    class="text-[11px]"
                                    :class="
                                        selectedEnvironment === environment
                                            ? 'text-primary-foreground/70'
                                            : 'text-muted-foreground'
                                    "
                                >
                                    {{ environmentSummaries[environment] }}
                                </span>
                            </button>
                        </div>
                    </Field>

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

            <Card v-if="showServices">
                <CardHeader
                    class="flex flex-row flex-wrap items-baseline justify-between gap-2 border-b"
                >
                    <CardTitle>{{ t('form.services') }}</CardTitle>
                    <span class="text-xs text-muted-foreground">{{
                        t('form.services_legend')
                    }}</span>
                </CardHeader>
                <CardContent class="space-y-5">
                    <Field
                        :key="'db-' + swapTick"
                        :class="{ 'env-stage': swapTick > 0 }"
                        :style="{ '--stage': '0' }"
                    >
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
                        :key="'services-' + swapTick"
                        :class="{ 'env-stage': swapTick > 0 }"
                        :style="{ '--stage': '1' }"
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
                        v-if="isPhp && selectedEnvironment === 'sail'"
                        class="flex min-h-11 items-center justify-between gap-2"
                    >
                        <Label for="devcontainer">{{
                            t('form.devcontainer')
                        }}</Label>
                        <Switch id="devcontainer" v-model="withDevcontainer" />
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

<style scoped>
.env-stage {
    animation: env-stage 340ms cubic-bezier(0.16, 1, 0.3, 1) both;
    animation-delay: calc(var(--stage, 0) * 70ms);
}

@keyframes env-stage {
    from {
        opacity: 0;
        transform: translateY(5px);
        filter: blur(2px);
    }

    to {
        opacity: 1;
        transform: none;
        filter: blur(0);
    }
}

@media (prefers-reduced-motion: reduce) {
    .env-stage {
        animation: none;
    }
}
</style>
