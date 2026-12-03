<script setup>
import { ref } from 'vue';
import { Link } from '@inertiajs/vue3';
import Wordmark from '../Wordmark.vue';
import { shareCard } from '../../shareCard.js';

const props = defineProps({
    data: Object,
    year: Number,
    latest: { type: Boolean, default: true },
    years: { type: Array, default: () => [] },
});
const emit = defineEmits(['replay']);

const busy = ref(false);
const status = ref('');

async function share() {
    if (busy.value) return;
    busy.value = true;
    status.value = '';
    try {
        const result = await shareCard(props.data, props.year);
        status.value = result === 'downloaded' ? 'Saved your card as an image.' : '';
    } catch {
        status.value = 'Something went wrong making your card. Try again?';
    } finally {
        busy.value = false;
    }
}
</script>

<template>
    <div class="share">
        <div class="share__glow" aria-hidden="true" />

        <div class="slide-body">
            <article class="card rise" style="--i: 0">
                <Wordmark tone="ink" />
                <p class="card__name">{{ data.name }}</p>
                <p class="card__tagline">{{ data.tagline }}</p>
                <div class="card__grid">
                    <div v-for="stat in data.stats" :key="stat.label" class="card__tile">
                        <p class="card__value">{{ stat.value }}</p>
                        <p class="card__label">{{ stat.label }}</p>
                    </div>
                </div>
            </article>

            <div class="spacer" />

            <nav v-if="years.length" class="share__years rise" style="--i: 1" aria-label="Your other years">
                <span class="share__years-label">{{ latest ? 'Past years' : 'Other years' }}</span>
                <Link v-for="y in years" :key="y.year" :href="y.href" class="pill share__year">
                    {{ y.year }}
                    <svg viewBox="0 0 24 24" width="14" height="14" aria-hidden="true"><path d="M9 6l6 6-6 6" /></svg>
                </Link>
            </nav>

            <p class="share__status" role="status" aria-live="polite">{{ status }}</p>

            <div class="share__actions">
                <button class="share__btn share__btn--primary rise" style="--i: 2" :disabled="busy" @click="share">
                    {{ busy ? 'Making your card…' : 'Share my card' }}
                </button>
                <button class="share__btn share__btn--ghost rise" style="--i: 3" @click="emit('replay')">Replay</button>
            </div>
        </div>
    </div>
</template>

<style scoped>
.share {
    position: absolute;
    inset: 0;
}

.share__glow {
    position: absolute;
    left: 50%;
    top: 50px;
    width: 560px;
    height: 560px;
    margin-left: -280px;
    border-radius: 50%;
    background: radial-gradient(circle, rgba(15, 181, 162, 0.2) 0%, rgba(15, 181, 162, 0) 68%);
}

.card {
    margin-top: 6px;
    padding: 24px 22px 22px;
    border-radius: 30px;
    background: var(--cream);
    color: var(--ink);
}

.card__name {
    padding-top: 26px;
    font-size: 34px;
    font-weight: 800;
    line-height: 1;
    letter-spacing: -0.035em;
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
}

.card__tagline {
    padding-top: 4px;
    font-size: 16px;
    font-weight: 600;
    color: var(--slate);
}

.card__grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 10px;
    padding-top: 20px;
}

.card__tile {
    padding: 14px 14px 12px;
    border-radius: 16px;
    background: var(--sand);
}

.card__value {
    font-size: 28px;
    font-weight: 800;
    line-height: 1;
    letter-spacing: -0.035em;
    color: var(--teal-deep);
}

.card__label {
    padding-top: 6px;
    font-size: 13px;
    font-weight: 600;
    color: var(--slate);
}

.share__years {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 8px;
    margin-bottom: 14px;
}

.share__years-label {
    margin-right: 4px;
    font-size: 14px;
    font-weight: 700;
    color: var(--mist);
}

.share__year {
    gap: 4px;
    padding: 8px 12px 9px 15px;
    border: 1px solid rgba(255, 253, 248, 0.35);
    color: var(--cream);
    font-size: 15px;
    font-weight: 800;
    text-decoration: none;
    transition: background-color 0.2s ease, border-color 0.2s ease;
}

.share__year:hover {
    border-color: var(--teal);
    background: rgba(15, 181, 162, 0.12);
}

.share__year svg {
    fill: none;
    stroke: currentColor;
    stroke-width: 2.5;
    stroke-linecap: round;
    stroke-linejoin: round;
}

.share__status {
    min-height: 20px;
    margin-bottom: 10px;
    font-size: 13px;
    text-align: center;
    color: var(--mist);
}

.share__actions {
    display: flex;
    flex-direction: column;
    gap: 10px;
}

.share__btn {
    height: 56px;
    border-radius: 999px;
    font-size: 17px;
    font-weight: 800;
    cursor: pointer;
    transition:
        transform 0.15s ease,
        background-color 0.2s ease,
        opacity 0.2s ease;
}

.share__btn:active {
    transform: scale(0.98);
}

.share__btn--primary {
    border: 0;
    background: var(--teal);
    color: var(--ink);
}

.share__btn--primary:hover {
    background: #19c4b0;
}

.share__btn--primary:disabled {
    opacity: 0.7;
    cursor: progress;
}

.share__btn--ghost {
    border: 1px solid var(--cream);
    background: transparent;
    color: var(--cream);
}

.share__btn--ghost:hover {
    background: rgba(255, 253, 248, 0.08);
}
</style>
