<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { computed } from 'vue';
import { useI18n } from 'vue-i18n';

interface GlossaryIndexPageProps {
    locale: string;
    terms: { slug: string; category: string; title: string; summary: string }[];
}

const { t } = useI18n();
const props = defineProps<GlossaryIndexPageProps>();

const categoryOrder: Record<string, number> = {
    Concept: 0,
    Service: 1,
    Database: 2,
    'Admin UI': 3,
    'Starter Kit': 4,
    Testing: 5,
    Auth: 6,
    Runtime: 7,
};

const grouped = computed(() => {
    const groups: Record<
        string,
        { slug: string; category: string; title: string; summary: string }[]
    > = {};

    for (const term of props.terms) {
        if (!groups[term.category]) {
            groups[term.category] = [];
        }

        groups[term.category].push(term);
    }

    return Object.entries(groups)
        .sort(([a], [b]) => (categoryOrder[a] ?? 99) - (categoryOrder[b] ?? 99))
        .map(([category, items]) => ({ category, items }));
});
</script>

<template>
    <main class="mx-auto w-full max-w-5xl px-5 py-7">
        <section class="mb-6">
            <h1
                class="max-w-[32ch] text-[1.75rem] leading-[1.1] font-bold tracking-[-0.03em]"
            >
                {{ t('glossary.page_title') }}
            </h1>
            <p
                class="mt-2.5 max-w-prose text-sm leading-normal text-muted-foreground"
            >
                {{ t('glossary.meta_description') }}
            </p>
        </section>

        <p class="mb-8 text-sm">
            {{ t('guides.page_title') }}:
            <Link
                :href="`/${locale}/guides`"
                prefetch
                class="underline underline-offset-4 hover:text-foreground"
            >
                {{ t('guides.back_to_guides') }}
            </Link>
        </p>

        <div v-for="group in grouped" :key="group.category" class="mb-10">
            <h2 class="mb-4 text-lg font-semibold">
                {{ group.category }}
            </h2>
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
                <Link
                    v-for="term in group.items"
                    :key="term.slug"
                    :href="`/${locale}/glossary/${term.slug}`"
                    prefetch
                    class="rounded-lg border border-border bg-card p-4 transition-colors hover:bg-accent"
                >
                    <h3 class="font-medium">{{ term.title }}</h3>
                    <p class="mt-1 text-xs text-muted-foreground">
                        {{ term.summary }}
                    </p>
                </Link>
            </div>
        </div>
    </main>
</template>
