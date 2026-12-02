<script setup>
import CountUp from '../CountUp.vue';

defineProps({ data: Object, year: Number });
</script>

<template>
    <div class="slide-body admin">
        <p class="eyebrow rise" style="--i: 0">Maintenance</p>
        <h2 class="headline admin__title rise" style="--i: 1">{{ data.title }}</h2>

        <div class="admin__grid">
            <div v-for="(stat, i) in data.stats" :key="stat.label" class="admin__tile rise" :style="{ '--i': 2 + i }">
                <p class="admin__value"><CountUp :value="stat.value" :delay="400 + i * 90" /></p>
                <p class="admin__label">{{ stat.label }}</p>
            </div>
        </div>

        <div class="spacer" />

        <ul class="admin__wikis" aria-label="Wikis you look after">
            <li v-for="(wiki, i) in data.wikis" :key="wiki" class="pill admin__wiki rise" :style="{ '--i': 6 + i }">
                {{ wiki }}
            </li>
        </ul>
    </div>
</template>

<style scoped>
.admin {
    --accent: var(--mint);
}

.admin__title {
    padding: 14px 0 36px;
    font-size: 52px;
    line-height: 0.98;
    letter-spacing: -0.035em;
}

.admin__grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 10px;
}

.admin__tile {
    padding: 18px 18px 20px;
    border-radius: 22px;
    background: rgba(20, 28, 27, 0.34);
}

.admin__value {
    font-size: 44px;
    font-weight: 800;
    line-height: 1;
    letter-spacing: -0.04em;
}

.admin__label {
    padding-top: 8px;
    font-size: 15px;
    font-weight: 600;
    color: var(--mint);
}

.admin__wikis {
    display: flex;
    flex-wrap: wrap;
    gap: 8px;
    margin: 0;
    padding: 0;
    list-style: none;
}

.admin__wiki {
    padding: 8px 14px 10px;
    background: rgba(255, 253, 248, 0.16);
    font-size: 14px;
    font-weight: 600;
}
</style>
