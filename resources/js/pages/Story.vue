<script setup>
import { computed, nextTick, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import { Head, Link } from '@inertiajs/vue3';
import Wordmark from '../components/Wordmark.vue';
import IntroSlide from '../components/slides/IntroSlide.vue';
import EditsSlide from '../components/slides/EditsSlide.vue';
import RhythmSlide from '../components/slides/RhythmSlide.vue';
import WikisSlide from '../components/slides/WikisSlide.vue';
import HighlightsSlide from '../components/slides/HighlightsSlide.vue';
import AdminSlide from '../components/slides/AdminSlide.vue';
import NetworkSlide from '../components/slides/NetworkSlide.vue';
import StuckSlide from '../components/slides/StuckSlide.vue';
import StyleSlide from '../components/slides/StyleSlide.vue';
import ShareSlide from '../components/slides/ShareSlide.vue';
import EmptySlide from '../components/slides/EmptySlide.vue';

const props = defineProps({
    wrapped: { type: Object, required: true },
    demo: { type: Boolean, default: false },
});

/** How long each slide stays up before moving on by itself. */
const SLIDE_MS = 8000;
/** Holding a press longer than this pauses instead of navigating. */
const HOLD_MS = 220;

/*
 * Each slide picks a theme so the shared chrome (progress bar, wordmark)
 * flips colours to match its background, exactly as in the Figma frames.
 * `auto: false` slides wait for a tap instead of timing out.
 */
const slides = computed(() => {
    const w = props.wrapped;
    if (w.empty) {
        return [{ key: 'empty', component: EmptySlide, theme: 'dark', auto: false, data: w }];
    }
    return [
        { key: 'intro', component: IntroSlide, theme: 'dark', auto: false, data: w },
        { key: 'edits', component: EditsSlide, theme: 'teal', data: w.edits },
        w.rhythm && { key: 'rhythm', component: RhythmSlide, theme: 'dark', data: w.rhythm },
        { key: 'wikis', component: WikisSlide, theme: 'sand', data: w.wikis },
        w.highlights && { key: 'highlights', component: HighlightsSlide, theme: 'dark', data: w.highlights },
        w.admin && { key: 'admin', component: AdminSlide, theme: 'deep', data: w.admin },
        w.network && { key: 'network', component: NetworkSlide, theme: 'dark', data: w.network },
        w.stuck && { key: 'stuck', component: StuckSlide, theme: 'dark', data: w.stuck },
        w.style && { key: 'style', component: StyleSlide, theme: 'sand', data: w.style },
        { key: 'share', component: ShareSlide, theme: 'dark', auto: false, data: w.share },
    ].filter(Boolean);
});

const index = ref(0);
const progress = ref(0);
const paused = ref(false);
const current = computed(() => slides.value[index.value]);
const isLast = computed(() => index.value === slides.value.length - 1);

/* ---- Navigation ---------------------------------------------------- */

function goTo(i) {
    index.value = Math.max(0, Math.min(slides.value.length - 1, i));
    progress.value = 0;
}
const next = () => !isLast.value && goTo(index.value + 1);
const prev = () => goTo(index.value - 1);
const restart = () => goTo(0);

/* ---- Auto-advance ---------------------------------------------------- */

let frame = null;
let last = null;

function tick(now) {
    if (last !== null && !paused.value && current.value.auto !== false) {
        progress.value += (now - last) / SLIDE_MS;
        if (progress.value >= 1) {
            isLast.value ? (progress.value = 1) : next();
        }
    }
    last = now;
    frame = requestAnimationFrame(tick);
}

/* ---- Tap / hold ---------------------------------------------------- */

let holdTimer = null;
let held = false;
let pressing = false;

function onPointerDown(e) {
    if (e.button !== 0 || e.target.closest('a, button')) return;
    pressing = true;
    held = false;
    holdTimer = setTimeout(() => {
        held = true;
        paused.value = true;
    }, HOLD_MS);
}

function onPointerUp(e) {
    if (!pressing) return;
    pressing = false;
    clearTimeout(holdTimer);
    if (held) {
        paused.value = false;
        return;
    }
    const rect = e.currentTarget.getBoundingClientRect();
    (e.clientX - rect.left) / rect.width < 0.3 ? prev() : next();
}

function onPointerCancel() {
    pressing = false;
    clearTimeout(holdTimer);
    if (held) paused.value = false;
}

function onKey(e) {
    if (e.target.closest('input, textarea')) return;
    if (e.key === 'ArrowRight') next();
    else if (e.key === 'ArrowLeft') prev();
    else if (e.key === ' ') {
        e.preventDefault();
        paused.value = !paused.value;
    } else if (e.key === 'Home') restart();
    else return;
}

function onVisibility() {
    paused.value = document.hidden;
}

/* ---- Fit the 390x844 design to the screen ---------------------------- */

const viewport = ref({ w: 390, h: 844 });
const layout = computed(() => {
    const { w, h } = viewport.value;

    // Wide screens: show the story as a phone-sized card in the middle.
    if (w >= 720 && h >= 560) {
        const scale = Math.min((h - 64) / 844, 1.1);
        return { mode: 'framed', scale, width: 390, height: 844 };
    }

    // Phones: fill the screen. Scale to the width, but never squash the
    // layout below 720 design-px tall (short phones scale down instead).
    let scale = w / 390;
    if (h / scale < 720) scale = h / 720;
    return { mode: 'full', scale, width: w / scale, height: h / scale };
});

function measure() {
    viewport.value = { w: window.innerWidth, h: window.innerHeight };
}

/* ---- Lifecycle ---------------------------------------------------- */

const stage = ref(null);

onMounted(() => {
    measure();
    window.addEventListener('resize', measure);
    window.addEventListener('keydown', onKey);
    document.addEventListener('visibilitychange', onVisibility);
    frame = requestAnimationFrame(tick);
    stage.value?.focus({ preventScroll: true });
});

onBeforeUnmount(() => {
    cancelAnimationFrame(frame);
    clearTimeout(holdTimer);
    window.removeEventListener('resize', measure);
    window.removeEventListener('keydown', onKey);
    document.removeEventListener('visibilitychange', onVisibility);
});

// Keep the browser chrome (and the desktop backdrop) in step with the slide.
const themeColors = { dark: '#141c1b', teal: '#0fb5a2', sand: '#f3f0ea', deep: '#017a6d' };
watch(
    current,
    async (slide) => {
        await nextTick();
        document.querySelector('meta[name="theme-color"]')?.setAttribute('content', themeColors[slide.theme]);
    },
    { immediate: true },
);

function segmentFill(i) {
    if (i < index.value) return 1;
    if (i > index.value) return 0;
    return current.value.auto === false ? 1 : progress.value;
}
</script>

<template>
    <Head title="Your year" />

    <div
        :class="['story', `story--${layout.mode}`, `theme-${current.theme}`, { paused }]"
        :style="{ '--frame-w': `${layout.width * layout.scale}px` }"
    >
        <div
            class="story__frame"
            :style="{
                width: `${layout.width * layout.scale}px`,
                height: `${layout.height * layout.scale}px`,
            }"
        >
            <section
                ref="stage"
                class="stage"
                tabindex="-1"
                aria-roledescription="story"
                :aria-label="`Slide ${index + 1} of ${slides.length}`"
                :style="{
                    width: `${layout.width}px`,
                    height: `${layout.height}px`,
                    transform: `scale(${layout.scale})`,
                }"
                @pointerdown="onPointerDown"
                @pointerup="onPointerUp"
                @pointercancel="onPointerCancel"
                @pointerleave="onPointerCancel"
                @contextmenu.prevent
            >
                <Transition name="slide">
                    <component
                        :is="current.component"
                        :key="current.key"
                        :data="current.data"
                        :year="wrapped.year"
                        class="stage__slide"
                        @next="next"
                        @replay="restart"
                    />
                </Transition>

                <!-- Shared chrome, drawn over every slide -->
                <div class="progress" role="tablist" aria-label="Slides">
                    <button
                        v-for="(slide, i) in slides"
                        :key="slide.key"
                        class="progress__seg"
                        role="tab"
                        :aria-selected="i === index"
                        :aria-label="`Go to slide ${i + 1}`"
                        @click="goTo(i)"
                    >
                        <span class="progress__fill" :style="{ transform: `scaleX(${segmentFill(i)})` }" />
                    </button>
                </div>

                <header class="chrome">
                    <Wordmark :tone="current.theme === 'teal' || current.theme === 'sand' ? 'ink' : 'cream'" />
                    <span class="chrome__label">
                        <span v-if="paused" class="chrome__paused">Paused · </span>Wrapped {{ wrapped.year }}
                    </span>
                </header>
            </section>
        </div>

        <!-- Desktop-only controls around the phone frame -->
        <template v-if="layout.mode === 'framed'">
            <button class="side-nav side-nav--prev" :disabled="index === 0" aria-label="Previous slide" @click="prev">
                <svg viewBox="0 0 24 24" width="22" height="22" aria-hidden="true"><path d="M15 6l-6 6 6 6" /></svg>
            </button>
            <button class="side-nav side-nav--next" :disabled="isLast" aria-label="Next slide" @click="next">
                <svg viewBox="0 0 24 24" width="22" height="22" aria-hidden="true"><path d="M9 6l6 6-6 6" /></svg>
            </button>

            <div class="desk-bar">
                <Link href="/" class="desk-bar__link">← Back to WikiOasis Wrapped</Link>
                <span class="desk-bar__hint">
                    <kbd>←</kbd> <kbd>→</kbd> to move · <kbd>Space</kbd> to {{ paused ? 'resume' : 'pause' }}
                    <template v-if="demo"> · Demo data</template>
                </span>
            </div>
        </template>
    </div>
</template>

<style scoped>
.story {
    --bg: var(--ink);
    --fg: var(--cream);
    --muted: var(--mist);
    --bar-on: var(--cream);
    --bar-off: rgba(255, 253, 248, 0.28);

    position: fixed;
    inset: 0;
    display: grid;
    place-items: center;
    overflow: hidden;
    background: var(--bg);
    transition: background-color 0.5s ease;
    user-select: none;
    -webkit-user-select: none;
    -webkit-tap-highlight-color: transparent;
}

.theme-teal {
    --bg: var(--teal);
    --fg: var(--ink);
    --muted: var(--slate);
    --bar-on: var(--ink);
    --bar-off: rgba(20, 28, 27, 0.22);
}

.theme-sand {
    --bg: var(--sand);
    --fg: var(--ink);
    --muted: var(--slate);
    --bar-on: var(--ink);
    --bar-off: rgba(20, 28, 27, 0.22);
}

.theme-deep {
    --bg: var(--teal-deep);
}

/* On desktop the page around the phone is a darker take on the slide colour. */
.story--framed {
    background:
        radial-gradient(circle at 50% 40%, color-mix(in srgb, var(--bg) 38%, transparent), transparent 65%),
        var(--ink);
}

.story--full {
    place-items: start;
}

.story__frame {
    position: relative;
    flex: none;
}

.story--framed .story__frame {
    border-radius: 44px;
    overflow: hidden;
    box-shadow:
        0 0 0 1px rgba(255, 253, 248, 0.08),
        0 40px 100px rgba(0, 0, 0, 0.5);
}

.stage {
    position: absolute;
    top: 0;
    left: 0;
    overflow: hidden;
    transform-origin: top left;
    background: var(--bg);
    color: var(--fg);
    transition: background-color 0.5s ease;
    outline: none;
    touch-action: manipulation;
    cursor: default;
}

.stage__slide {
    position: absolute;
    inset: 0;
}

/* ---- Slide transition ---- */
.slide-enter-active,
.slide-leave-active {
    transition:
        opacity 0.35s ease,
        transform 0.45s var(--ease-out);
}
.slide-enter-from {
    opacity: 0;
    transform: scale(1.02);
}
.slide-leave-to {
    opacity: 0;
    transform: scale(0.985);
}

/* ---- Progress bar ---- */
.progress {
    position: absolute;
    top: 16px;
    left: 16px;
    right: 16px;
    display: flex;
    gap: 4px;
    z-index: 3;
}

.progress__seg {
    flex: 1;
    height: 3px;
    padding: 0;
    border: 0;
    border-radius: 2px;
    background: var(--bar-off);
    overflow: hidden;
    cursor: pointer;
    position: relative;
    transition: background-color 0.5s ease;
}

/* Bigger hit area than the 3px line. */
.progress__seg::after {
    content: '';
    position: absolute;
    inset: -10px 0;
}

.progress__fill {
    display: block;
    height: 100%;
    background: var(--bar-on);
    transform-origin: left center;
    transition: background-color 0.5s ease;
}

/* ---- Header ---- */
.chrome {
    position: absolute;
    top: 34px;
    left: 24px;
    right: 24px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    z-index: 3;
    pointer-events: none;
}

.chrome__label {
    font-size: 12px;
    font-weight: 600;
    letter-spacing: 0.04em;
    color: var(--muted);
    transition: color 0.5s ease;
}

.chrome__paused {
    color: var(--fg);
}

/* ---- Desktop controls ---- */
.side-nav {
    position: fixed;
    top: 50%;
    width: 52px;
    height: 52px;
    margin-top: -26px;
    display: grid;
    place-items: center;
    border-radius: 50%;
    border: 1px solid rgba(255, 253, 248, 0.16);
    background: rgba(255, 253, 248, 0.06);
    color: var(--cream);
    cursor: pointer;
    transition:
        background-color 0.2s ease,
        opacity 0.2s ease,
        transform 0.2s ease;
}

.side-nav svg {
    fill: none;
    stroke: currentColor;
    stroke-width: 2;
    stroke-linecap: round;
    stroke-linejoin: round;
}

.side-nav:hover:not(:disabled) {
    background: rgba(255, 253, 248, 0.14);
    transform: scale(1.05);
}

.side-nav:disabled {
    opacity: 0.25;
    cursor: default;
}

.side-nav--prev {
    left: calc(50% - var(--frame-w) / 2 - 92px);
}
.side-nav--next {
    right: calc(50% - var(--frame-w) / 2 - 92px);
}

.desk-bar {
    position: fixed;
    left: 32px;
    right: 32px;
    bottom: 24px;
    display: flex;
    justify-content: space-between;
    align-items: center;
    font-size: 13px;
    color: var(--mist);
    pointer-events: none;
}

.desk-bar__link {
    pointer-events: auto;
    text-decoration: none;
    font-weight: 600;
}

.desk-bar__link:hover {
    color: var(--cream);
}

kbd {
    display: inline-block;
    min-width: 22px;
    padding: 1px 6px;
    border: 1px solid rgba(255, 253, 248, 0.2);
    border-radius: 6px;
    font: inherit;
    font-size: 12px;
    text-align: center;
    color: var(--cream);
}

@media (max-height: 700px) {
    .desk-bar {
        display: none;
    }
}
</style>
