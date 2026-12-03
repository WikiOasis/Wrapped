<script setup>
import { Link, router } from '@inertiajs/vue3';
import symbol from '../../../images/symbol.svg';

defineProps({
    data: Object,
    year: Number,
    latest: { type: Boolean, default: true },
    years: { type: Array, default: () => [] },
});
</script>

<template>
    <div class="slide-body empty">
        <div class="empty__art">
            <img :src="symbol" alt="" class="empty__symbol" />
        </div>

        <h1 class="headline empty__title rise" style="--i: 1">A quiet {{ year }}.</h1>
        <p class="lede rise" style="--i: 2">
            <template v-if="latest">No edits were found for you this year. Check back next year for Wrapped {{ year + 1 }}.</template>
            <template v-else>No edits were found for you in {{ year }}.</template>
        </p>

        <nav v-if="years.length" class="empty__years rise" style="--i: 3" aria-label="Your other years">
            <p class="empty__years-label">{{ latest ? 'Your past years' : 'Your other years' }}</p>
            <div class="empty__years-list">
                <Link v-for="y in years" :key="y.year" :href="y.href" class="pill empty__year">{{ y.year }}</Link>
            </div>
        </nav>

        <button class="empty__btn rise" style="--i: 4" @click="router.post('/auth/logout')">
            Sign in with a different account
        </button>
    </div>
</template>

<style scoped>
.empty__art {
    flex: 1 1 0;
    min-height: 0;
    display: flex;
    align-items: center;
    justify-content: center;
}

.empty__symbol {
    width: 140px;
    height: 178px;
    max-height: 100%;
    object-fit: contain;
    opacity: 0.35;
    filter: grayscale(0.4);
}

.empty__title {
    padding: 12px 0 14px;
    font-size: 48px;
    line-height: 0.98;
    letter-spacing: -0.035em;
}

.empty__years {
    padding-top: 24px;
}

.empty__years-label {
    font-size: 13px;
    font-weight: 700;
    color: var(--mist);
}

.empty__years-list {
    display: flex;
    flex-wrap: wrap;
    gap: 8px;
    padding-top: 10px;
}

.empty__year {
    padding: 9px 16px 10px;
    background: var(--teal);
    color: var(--ink);
    font-size: 15px;
    font-weight: 800;
    text-decoration: none;
}

.empty__btn {
    margin-top: 28px;
    height: 52px;
    border: 1px solid var(--cream);
    border-radius: 999px;
    background: transparent;
    font-size: 16px;
    font-weight: 700;
    cursor: pointer;
}
</style>
