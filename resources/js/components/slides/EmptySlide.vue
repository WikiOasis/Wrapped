<script setup>
import { router } from '@inertiajs/vue3';
import symbol from '../../../images/symbol.svg';

defineProps({ data: Object, year: Number });
</script>

<template>
    <div class="slide-body empty">
        <div class="empty__art">
            <img :src="symbol" alt="" class="empty__symbol" />
        </div>

        <p class="eyebrow rise" style="--i: 0">Hey {{ data.user.name }}</p>
        <h1 class="headline empty__title rise" style="--i: 1">A quiet {{ year }}. That's allowed.</h1>
        <p class="lede rise" style="--i: 2">
            We couldn't find any edits from you on WikiOasis this year, so there's nothing to wrap just yet. Your next
            edit is the start of next year's.
        </p>

        <button class="empty__btn rise" style="--i: 3" @click="router.post('/auth/logout')">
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
