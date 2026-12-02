<script setup>
import CountUp from '../CountUp.vue';

defineProps({ data: Object, year: Number });
</script>

<template>
    <div class="slide-body highlights">
        <p class="eyebrow rise" style="--i: 0">Highlights</p>
        <h2 class="headline highlights__title rise" style="--i: 1">{{ data.title }}</h2>

        <article v-if="data.streak" class="card streak rise" style="--i: 2">
            <div>
                <p class="card__label">Longest streak</p>
                <p class="streak__value"><CountUp :value="data.streak.days" :duration="1100" :delay="450" /></p>
                <p class="streak__unit">days in a row</p>
                <p class="streak__range">{{ data.streak.range }}</p>
            </div>
            <div class="streak__dots" aria-hidden="true">
                <span
                    v-for="n in data.streak.dots"
                    :key="n"
                    :class="['streak__dot', { 'streak__dot--on': n <= data.streak.filled }]"
                    :style="{ '--i': n }"
                />
            </div>
        </article>

        <article v-if="data.biggest" class="card biggest rise" style="--i: 3">
            <p class="card__label">Biggest single edit</p>
            <p class="biggest__value">{{ data.biggest.value }} <span class="biggest__unit">bytes</span></p>
            <p class="biggest__text">{{ data.biggest.text }}</p>
        </article>
    </div>
</template>

<style scoped>
.highlights__title {
    padding: 14px 0 24px;
    font-size: 44px;
    line-height: 1;
    letter-spacing: -0.035em;
}

.card {
    padding: 22px;
    border-radius: 24px;
    background: var(--ink-raised);
}

.card + .card {
    margin-top: 14px;
}

.card__label {
    font-size: 13px;
    font-weight: 700;
    color: var(--mist);
}

.streak {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
}

.streak__value {
    padding-top: 6px;
    font-size: 68px;
    font-weight: 800;
    line-height: 1;
    letter-spacing: -0.04em;
    color: var(--teal);
}

.streak__unit {
    padding-top: 4px;
    font-size: 15px;
    font-weight: 600;
}

.streak__range {
    padding-top: 2px;
    font-size: 13px;
    color: var(--mist);
}

.streak__dots {
    display: grid;
    grid-template-columns: repeat(7, 12px);
    gap: 6px;
}

.streak__dot {
    width: 12px;
    height: 12px;
    border-radius: 50%;
    background: var(--ink-line);
}

.streak__dot--on {
    background: var(--teal);
    animation: pop 0.4s var(--ease-out) both;
    animation-delay: calc(var(--i) * 18ms + 500ms);
}

@keyframes pop {
    from {
        background: var(--ink-line);
        transform: scale(0.4);
    }
}

.biggest__value {
    padding-top: 6px;
    font-size: 52px;
    font-weight: 800;
    line-height: 1.05;
    letter-spacing: -0.04em;
    color: var(--teal);
}

.biggest__unit {
    font-size: 20px;
    letter-spacing: -0.02em;
}

.biggest__text {
    padding-top: 6px;
    font-size: 16px;
    line-height: 1.4;
}
</style>
