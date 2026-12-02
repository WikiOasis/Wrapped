<script setup>
import CountUp from '../CountUp.vue';

defineProps({ data: Object, year: Number });
</script>

<template>
    <div class="slide-body network">
        <p class="eyebrow rise" style="--i: 0">Your global impact</p>
        <h2 class="headline network__title rise" style="--i: 1">{{ data.title }}</h2>
        <p class="lede network__lede rise" style="--i: 2">
            Every dot represents a wiki you interacted with. Brighter dots mean more than one edit.
        </p>

        <div class="network__dots" aria-hidden="true">
            <span
                v-for="(level, i) in data.dots"
                :key="i"
                :class="['network__dot', `network__dot--${level}`]"
                :style="{ '--i': i }"
            />
        </div>

        <div class="spacer" />

        <div class="network__stats">
            <div v-for="(stat, i) in data.stats" :key="stat.label" class="network__stat rise" :style="{ '--i': 4 + i }">
                <p class="network__value"><CountUp :value="stat.value" :delay="700 + i * 90" /></p>
                <p class="network__label">{{ stat.label }}</p>
            </div>
        </div>
    </div>
</template>

<style scoped>
.network__title {
    padding: 14px 0 10px;
    font-size: 50px;
    line-height: 0.98;
    letter-spacing: -0.035em;
}

.network__lede {
    padding-bottom: 22px;
}

.network__dots {
    display: grid;
    grid-template-columns: repeat(14, 16px);
    justify-content: center;
    gap: 8px;
    padding-top: 4px;
}

.network__dot {
    width: 16px;
    height: 16px;
    border-radius: 50%;
    animation: dot-in 0.5s var(--ease-out) both;
    animation-delay: calc(var(--i) * 8ms + 400ms);
}

.network__dot--1 {
    background: rgba(15, 181, 162, 0.28);
}
.network__dot--2 {
    background: rgba(15, 181, 162, 0.6);
}
.network__dot--3 {
    background: var(--teal);
}

@keyframes dot-in {
    from {
        opacity: 0;
        transform: scale(0.3);
    }
}

.network__stats {
    display: flex;
    gap: 10px;
}

.network__stat {
    flex: 1;
    min-width: 0;
    padding: 14px 12px;
    border-radius: 18px;
    background: var(--ink-raised);
}

.network__value {
    font-size: 30px;
    font-weight: 800;
    letter-spacing: -0.03em;
    color: var(--teal);
}

.network__label {
    padding-top: 4px;
    font-size: 12.5px;
    line-height: 1.3;
    color: var(--mist);
}
</style>
