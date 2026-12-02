<script setup>
import CountUp from '../CountUp.vue';

defineProps({ data: Object, year: Number });
</script>

<template>
    <div class="stuck">
        <div class="stuck__glow" aria-hidden="true" />

        <div class="slide-body">
            <p class="eyebrow rise" style="--i: 0">Your impact</p>
            <h2 class="headline stuck__title rise" style="--i: 1">Your edits stuck.</h2>

            <div class="stuck__hero">
                <p class="stuck__percent rise" style="--i: 2"><CountUp :value="data.percent" :duration="1300" />%</p>
                <p class="stuck__blurb rise" style="--i: 3">{{ data.blurb }}</p>
            </div>

            <ul class="stuck__rows">
                <li v-for="(row, i) in data.rows" :key="row.label" class="stuck__row rise" :style="{ '--i': 4 + i }">
                    <span class="stuck__value">{{ row.value }}</span>
                    <span class="stuck__label">{{ row.label }}</span>
                </li>
            </ul>
        </div>
    </div>
</template>

<style scoped>
.stuck {
    position: absolute;
    inset: 0;
}

.stuck__glow {
    position: absolute;
    left: 50%;
    top: 120px;
    width: 520px;
    height: 520px;
    margin-left: -260px;
    border-radius: 50%;
    background: radial-gradient(circle, rgba(15, 181, 162, 0.22) 0%, rgba(15, 181, 162, 0) 68%);
    animation: breathe 6s ease-in-out infinite;
}

@keyframes breathe {
    50% {
        transform: scale(1.06);
        opacity: 0.8;
    }
}

.stuck__title {
    padding-top: 14px;
    font-size: 46px;
    line-height: 1;
    letter-spacing: -0.035em;
}

.stuck__hero {
    flex: 0 1 306px;
    min-height: 220px;
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    gap: 8px;
    text-align: center;
}

.stuck__percent {
    font-size: 66px;
    font-weight: 800;
    line-height: 1;
    letter-spacing: -0.05em;
}

.stuck__blurb {
    max-width: 210px;
    font-size: 16px;
    line-height: 1.35;
    color: var(--mist);
}

.stuck__rows {
    margin: 0;
    padding: 0;
    list-style: none;
}

.stuck__row {
    display: grid;
    grid-template-columns: 76px 1fr;
    align-items: start;
    min-height: 78px;
    padding: 13px 0 16px;
    border-top: 1px solid var(--ink-line);
}

.stuck__row:last-child {
    min-height: 0;
}

.stuck__value {
    font-size: 26px;
    font-weight: 800;
    letter-spacing: -0.03em;
    color: var(--teal);
}

.stuck__label {
    padding-top: 1px;
    font-size: 15px;
    line-height: 1.35;
}
</style>
