<script setup>
import { computed } from 'vue';
import CountUp from '../CountUp.vue';

const props = defineProps({ data: Object, year: Number, latest: { type: Boolean, default: true } });

const numberSize = computed(() => {
    const chars = props.data.total.toLocaleString('en-GB').length;
    return chars <= 5 ? 136 : Math.floor((136 * 5) / chars);
});
</script>

<template>
    <div class="slide-body edits">
        <div class="spacer" />

        <p class="edits__lead rise" style="--i: 0">You made</p>
        <p class="edits__number rise" style="--i: 1" :style="{ fontSize: `${numberSize}px` }">
            <CountUp :value="data.total" :duration="1600" />
        </p>
        <p class="edits__unit rise" style="--i: 2">{{ latest ? 'edits this year.' : `edits in ${year}.` }}</p>
        <p class="edits__blurb rise" style="--i: 3">{{ data.blurb }}</p>

        <div v-if="data.chips.length" class="edits__chips">
            <span
                v-for="(chip, i) in data.chips"
                :key="chip"
                class="pill edits__chip rise"
                :style="{ '--i': 4 + i }"
            >{{ chip }}</span>
        </div>

        <div class="edits__tail" />
    </div>
</template>

<style scoped>
.edits {
    color: var(--ink);
}

.edits__lead {
    font-size: 28px;
    font-weight: 600;
}

.edits__number {
    margin: 6px 0 10px -4px;
    font-weight: 800;
    line-height: 0.86;
    letter-spacing: -0.055em;
    white-space: nowrap;
}

.edits__unit {
    font-size: 34px;
    font-weight: 800;
    letter-spacing: -0.02em;
}

.edits__blurb {
    max-width: 320px;
    padding: 22px 0 26px;
    font-size: 20px;
    font-weight: 600;
    line-height: 27px;
}

.edits__chips {
    display: flex;
    flex-wrap: wrap;
    gap: 10px;
}

.edits__chip {
    padding: 10px 16px 12px;
    background: var(--ink);
    color: var(--cream);
    font-size: 15px;
    font-weight: 700;
}

.edits__tail {
    height: 24px;
}
</style>
