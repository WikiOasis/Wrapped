<script setup>
import { computed } from 'vue';

const props = defineProps({ data: Object, year: Number });

const BAR_MAX = 190;
const bars = computed(() => {
    const max = Math.max(1, ...props.data.months.map((m) => m.count));
    return props.data.months.map((m, i) => ({
        ...m,
        height: Math.max(6, Math.round((m.count / max) * BAR_MAX)),
        peak: i === props.data.peakMonth,
    }));
});
</script>

<template>
    <div class="slide-body rhythm">
        <p class="eyebrow rise" style="--i: 0">Your schedule</p>
        <h2 class="headline rhythm__title rise" style="--i: 1">{{ data.title }}</h2>
        <p class="lede rhythm__lede rise" style="--i: 2">{{ data.blurb }}</p>

        <figure class="rhythm__chart rise" style="--i: 3">
            <figcaption class="sr-only">Edits per month</figcaption>
            <div class="rhythm__bars">
                <div v-for="(bar, i) in bars" :key="bar.name" class="rhythm__col" :title="`${bar.name}: ${bar.count.toLocaleString('en-GB')} edits`">
                    <div
                        :class="['rhythm__bar', { 'rhythm__bar--peak': bar.peak }]"
                        :style="{ height: `${bar.height}px`, '--i': i }"
                    />
                    <span class="rhythm__month" aria-hidden="true">{{ bar.label }}</span>
                </div>
            </div>
        </figure>

        <div class="rhythm__stats">
            <div class="rhythm__stat rise" style="--i: 5">
                <p class="rhythm__value">{{ data.peakHour }}</p>
                <p class="rhythm__label">Your peak hour</p>
            </div>
            <div class="rhythm__stat rise" style="--i: 6">
                <p class="rhythm__value">{{ data.peakDay }}</p>
                <p class="rhythm__label">Your peak day</p>
            </div>
        </div>
    </div>
</template>

<style scoped>
.rhythm__title {
    padding: 14px 0 10px;
    font-size: 52px;
    line-height: 0.98;
    letter-spacing: -0.035em;
}

.rhythm__lede {
    padding-bottom: 26px;
}

.rhythm__chart {
    margin: 0;
    padding: 22px 18px 16px;
    border-radius: 24px;
    background: var(--ink-raised);
}

.rhythm__bars {
    display: flex;
    align-items: flex-end;
    gap: 6px;
    height: 212px;
    border-bottom: 1px solid var(--ink-line);
}

.rhythm__col {
    flex: 1;
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 8px;
}

.rhythm__bar {
    width: 20px;
    border-radius: 6px 6px 3px 3px;
    background: var(--ink-line);
    transform-origin: bottom;
    animation: grow-up 0.9s var(--ease-out) both;
    animation-delay: calc(var(--i) * 45ms + 450ms);
}

.rhythm__bar--peak {
    background: var(--teal);
}

@keyframes grow-up {
    from {
        transform: scaleY(0);
    }
}

.rhythm__month {
    font-size: 11px;
    font-weight: 600;
    color: var(--mist);
}

.rhythm__stats {
    display: flex;
    gap: 12px;
    padding-top: 14px;
}

.rhythm__stat {
    flex: 1;
    padding: 16px 18px;
    border-radius: 18px;
    background: var(--ink-raised);
}

.rhythm__value {
    font-size: 34px;
    font-weight: 800;
    letter-spacing: -0.03em;
    color: var(--teal);
}

.rhythm__label {
    padding-top: 2px;
    font-size: 14px;
    color: var(--mist);
}
</style>
