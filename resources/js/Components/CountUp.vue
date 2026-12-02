<script setup>
import { onBeforeUnmount, onMounted, ref } from 'vue';

/**
 * Animates a number up from zero when it mounts. Accepts plain numbers or
 * pre-formatted strings like "1,092"; anything non-numeric is shown as-is.
 */
const props = defineProps({
    value: { type: [Number, String], required: true },
    duration: { type: Number, default: 1400 },
    delay: { type: Number, default: 250 },
});

const target = Number(String(props.value).replace(/,/g, ''));
const animatable = Number.isFinite(target) && target > 0;
const format = (n) => Math.round(n).toLocaleString('en-GB');

const shown = ref(animatable ? format(0) : String(props.value));
let frame = null;
let timeout = null;

onMounted(() => {
    if (!animatable || window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
        shown.value = animatable ? format(target) : String(props.value);
        return;
    }

    timeout = setTimeout(() => {
        const start = performance.now();
        const tick = (now) => {
            const t = Math.min(1, (now - start) / props.duration);
            const eased = 1 - Math.pow(1 - t, 4);
            shown.value = format(target * eased);
            if (t < 1) frame = requestAnimationFrame(tick);
        };
        frame = requestAnimationFrame(tick);
    }, props.delay);
});

onBeforeUnmount(() => {
    cancelAnimationFrame(frame);
    clearTimeout(timeout);
});
</script>

<template>
    <span class="count-up" :aria-label="String(value)">{{ shown }}</span>
</template>

<style scoped>
.count-up {
    font-variant-numeric: tabular-nums;
}
</style>
