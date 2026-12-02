<script setup>
import { computed } from 'vue';
import symbol from '../../../images/symbol-primary.svg';

const props = defineProps({ data: Object, year: Number });

/*
 * Donut drawn from the data: one stroked circle per segment, dashed so each
 * covers its share. Starts at 12 o'clock and runs clockwise, with a small
 * gap between segments, like the Figma frame.
 */
const R = 87.5;
const C = 2 * Math.PI * R;
const GAP = 2.2;

const segments = computed(() => {
    let offset = 0;
    return props.data.mix
        .filter((m) => m.percent > 0)
        .map((m, i) => {
            const length = (m.percent / 100) * C;
            const seg = {
                ...m,
                dash: `${Math.max(0, length - GAP)} ${C}`,
                offset: -offset,
                delay: 350 + i * 180,
            };
            offset += length;
            return seg;
        });
});

const summary = computed(() => props.data.mix.map((m) => `${m.percent}% ${m.label.toLowerCase()}`).join(', '));
</script>

<template>
    <div class="slide-body style">
        <p class="eyebrow rise" style="--i: 0">Your editing style</p>
        <h2 class="headline style__title rise" style="--i: 1">
            You're a <span class="style__persona">{{ data.persona }}.</span>
        </h2>

        <div class="style__donut rise" style="--i: 2">
            <svg viewBox="0 0 210 210" width="210" height="210" role="img" :aria-label="`Editing mix: ${summary}`">
                <g transform="rotate(-90 105 105)">
                    <circle
                        v-for="seg in segments"
                        :key="seg.key"
                        class="style__seg"
                        cx="105"
                        cy="105"
                        :r="R"
                        fill="none"
                        :stroke="seg.color"
                        stroke-width="35"
                        :stroke-dasharray="seg.dash"
                        :stroke-dashoffset="seg.offset"
                        :style="{ animationDelay: `${seg.delay}ms`, '--len': C }"
                    />
                </g>
            </svg>
            <img :src="symbol" alt="" class="style__symbol" />
        </div>

        <p class="style__blurb rise" style="--i: 3">{{ data.blurb }}</p>

        <ul class="style__legend">
            <li v-for="(m, i) in data.mix" :key="m.key" class="style__row rise" :style="{ '--i': 4 + i }">
                <span class="style__swatch" :style="{ background: m.color }" />
                <span class="style__label">{{ m.label }}</span>
                <span class="style__desc">{{ m.desc }}</span>
                <span class="style__pct">{{ m.percent }}%</span>
            </li>
        </ul>
    </div>
</template>

<style scoped>
.style {
    --accent: var(--teal-deep);
    --heading: var(--ink);
    color: var(--ink);
}

.style__title {
    padding: 14px 0 20px;
    font-size: 56px;
    line-height: 0.96;
    letter-spacing: -0.04em;
}

.style__persona {
    color: var(--teal-deep);
}

.style__donut {
    position: relative;
    align-self: center;
    width: 210px;
    height: 210px;
    margin-bottom: 18px;
}

.style__seg {
    animation: draw 0.9s var(--ease-out) both;
}

@keyframes draw {
    from {
        stroke-dasharray: 0 var(--len);
    }
}

.style__symbol {
    position: absolute;
    left: 78px;
    top: 70px;
    width: 52.83px;
    height: 69.95px;
}

.style__blurb {
    padding-bottom: 8px;
    font-size: 17px;
    font-weight: 600;
    line-height: 1.45;
}

.style__legend {
    margin: 0;
    padding: 0;
    list-style: none;
}

.style__row {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 9px 0;
}

.style__swatch {
    flex: none;
    width: 14px;
    height: 14px;
    border-radius: 4px;
}

.style__label {
    min-width: 92px;
    font-size: 16px;
    font-weight: 800;
}

.style__desc {
    flex: 1;
    min-width: 0;
    font-size: 14px;
    color: var(--slate);
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
}

.style__pct {
    font-size: 16px;
    font-weight: 800;
}
</style>
