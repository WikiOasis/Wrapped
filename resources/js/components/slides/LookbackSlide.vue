<script setup>
defineProps({ data: Object, year: Number });
</script>

<template>
    <div class="slide-body lookback">
        <p class="eyebrow rise" style="--i: 0">Looking back</p>
        <h2 class="headline lookback__title rise" style="--i: 1">{{ data.title }}</h2>
        <p class="lookback__blurb rise" style="--i: 2">{{ data.blurb }}</p>

        <div class="spacer" />

        <div class="lookback__chart" role="img" :aria-label="data.years.map((y) => `${y.year}: ${y.label} edits`).join(', ')">
            <div
                v-for="(y, i) in data.years"
                :key="y.year"
                :class="['lookback__col', { 'lookback__col--now': y.current }]"
            >
                <span class="lookback__value rise" :style="{ '--i': 3 + i }">{{ y.label }}</span>
                <div class="lookback__bar-wrap">
                    <div
                        class="lookback__bar"
                        :style="{ height: `${Math.max(y.ratio * 100, y.edits ? 4 : 1.5)}%`, '--i': i }"
                    />
                </div>
                <span class="lookback__year">{{ y.year }}</span>
            </div>
        </div>
        <p class="lookback__axis">edits per year</p>

        <ul class="lookback__rows">
            <li v-for="(row, i) in data.rows" :key="row.label" class="lookback__row rise" :style="{ '--i': 6 + i }">
                <span class="lookback__row-value">{{ row.value }}</span>
                <span class="lookback__row-label">{{ row.label }}</span>
                <span
                    :class="['pill', 'lookback__delta', {
                        'lookback__delta--up': row.trend > 0,
                        'lookback__delta--down': row.trend < 0,
                    }]"
                >
                    {{ row.delta }}<span class="sr-only"> on {{ data.versus }}</span>
                </span>
            </li>
        </ul>
        <p class="lookback__versus rise" style="--i: 9">Compared with {{ data.versus }}</p>
    </div>
</template>

<style scoped>
.lookback {
    --accent: var(--ink);
    --heading: var(--ink);
    color: var(--ink);
}

.lookback__title {
    padding: 10px 0 10px;
    font-size: 44px;
    line-height: 1;
    letter-spacing: -0.035em;
}

.lookback__blurb {
    max-width: 330px;
    font-size: 18px;
    font-weight: 600;
    line-height: 25px;
}

.lookback__chart {
    display: flex;
    align-items: stretch;
    gap: 14px;
    height: 220px;
}

.lookback__col {
    flex: 1 1 0;
    min-width: 0;
    display: flex;
    flex-direction: column;
    align-items: center;
}

.lookback__value {
    padding-bottom: 8px;
    font-size: 20px;
    font-weight: 800;
    letter-spacing: -0.02em;
    white-space: nowrap;
}

.lookback__bar-wrap {
    flex: 1;
    width: 100%;
    display: flex;
    align-items: flex-end;
}

.lookback__bar {
    width: 100%;
    border-radius: 14px 14px 6px 6px;
    background: rgba(20, 28, 27, 0.22);
    transform-origin: bottom;
    animation: grow-up 0.9s var(--ease-out) both;
    animation-delay: calc(var(--i, 0) * 120ms + 450ms);
}

.lookback__col--now .lookback__bar {
    background: var(--ink);
}

@keyframes grow-up {
    from {
        transform: scaleY(0);
    }
}

.lookback__year {
    padding-top: 8px;
    font-size: 15px;
    font-weight: 700;
    color: rgba(20, 28, 27, 0.7);
}

.lookback__col--now .lookback__year {
    color: var(--ink);
    font-weight: 800;
}

.lookback__axis {
    padding-top: 4px;
    font-size: 12px;
    font-weight: 600;
    text-align: center;
    color: rgba(20, 28, 27, 0.6);
}

.lookback__rows {
    margin: 0;
    padding: 18px 0 0;
    list-style: none;
}

.lookback__row {
    display: flex;
    align-items: baseline;
    gap: 10px;
    padding: 10px 0;
    border-top: 1px solid rgba(20, 28, 27, 0.16);
}

.lookback__row-value {
    min-width: 56px;
    font-size: 22px;
    font-weight: 800;
    letter-spacing: -0.02em;
}

.lookback__row-label {
    flex: 1;
    font-size: 15px;
    font-weight: 600;
}

.lookback__delta {
    padding: 4px 10px 5px;
    background: rgba(20, 28, 27, 0.12);
    font-size: 13px;
    font-weight: 800;
}

.lookback__delta--up {
    background: var(--ink);
    color: var(--teal);
}

.lookback__delta--down {
    background: transparent;
    box-shadow: inset 0 0 0 1.5px rgba(20, 28, 27, 0.4);
}

.lookback__versus {
    padding-top: 6px;
    font-size: 12px;
    font-weight: 600;
    color: rgba(20, 28, 27, 0.6);
}
</style>
