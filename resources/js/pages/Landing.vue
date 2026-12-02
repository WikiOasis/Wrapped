<script setup>
import { computed } from 'vue';
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import Wordmark from '../components/Wordmark.vue';
import pencil from '../../images/icon-pencil.svg';
import globe from '../../images/icon-globe.svg';
import trend from '../../images/icon-trend.svg';

defineProps({
    year: Number,
    demo: Boolean,
});

const page = usePage();
const user = computed(() => page.props.auth?.user);
const error = computed(() => page.props.flash?.error);

const features = [
    { icon: pencil, title: 'Your edits', text: 'Counts, streaks, your biggest rewrite.' },
    { icon: globe, title: 'Your wikis', text: 'Where you spent your year editing.' },
    { icon: trend, title: 'Your mark', text: 'Pages you started, people you welcomed, edits that stuck.' },
];

const mockBars = [48, 77, 61, 160, 112, 83];
</script>

<template>
    <Head :title="`Wrapped ${year}`" />

    <div class="landing">
      <div class="landing__inner">
        <div class="rings" aria-hidden="true">
            <span v-for="n in 4" :key="n" :class="`ring ring--${n}`" />
        </div>

        <nav class="nav">
            <Link href="/" aria-label="WikiOasis Wrapped home"><Wordmark large /></Link>
            <div class="nav__links">
                <a href="#how-it-works">How it works</a>
                <a href="#privacy">Privacy</a>
            </div>
        </nav>

        <main class="hero">
            <div class="hero__copy">
                <p v-if="error" class="hero__error" role="alert">{{ error }}</p>

                <h1 class="hero__title rise" style="--i: 0">Your year on WikiOasis, wrapped.</h1>
                <p class="hero__lede rise" style="--i: 1">
                    Let’s see your impact on WikiOasis this year. 365 days, summarised in a 2 minute reel.
                </p>

                <div class="hero__cta rise" style="--i: 2">
                    <Link v-if="user" href="/wrapped" class="btn">See your {{ year }}</Link>
                    <a v-else href="/auth/login" class="btn">Continue with WikiOasis</a>

                    <a v-if="demo" href="/demo" class="hero__demo">or try the demo</a>
                </div>

                <p v-if="user" class="hero__fine rise" style="--i: 3">
                    Signed in as <strong>{{ user.name }}</strong>.
                    <button class="linkish" @click="router.post('/auth/logout')">Not you?</button>
                </p>
                <p v-else class="hero__fine rise" style="--i: 3">
                    We only read your public contributions and logs. Nothing is posted on your behalf. Revoke access
                    any time at Special:OAuthManageMyGrants.
                </p>
            </div>

            <!-- Decorative stacked phones, as in the Figma landing frame -->
            <div class="phones" aria-hidden="true">
                <div class="phone phone--back">
                    <div class="phone__bars phone__bars--light"><i class="on" /><i class="on" /><i class="on" /><i /></div>
                    <p class="phone__owl">You're a night owl.</p>
                    <div class="phone__chart">
                        <i v-for="(h, n) in mockBars" :key="n" :class="{ peak: n === 3 }" :style="{ height: `${h}px` }" />
                    </div>
                </div>
                <div class="phone phone--front">
                    <div class="phone__bars phone__bars--dark"><i class="on" /><i class="on" /><i /><i /></div>
                    <p class="phone__lead">You made</p>
                    <p class="phone__number">2,847</p>
                    <p class="phone__unit">edits this year.</p>
                </div>
            </div>
        </main>

        <section class="features" aria-label="What's inside">
            <div v-for="(f, i) in features" :key="f.title" class="feature rise" :style="{ '--i': 4 + i }">
                <img :src="f.icon" alt="" width="22" height="22" />
                <p class="feature__title">{{ f.title }}</p>
                <p class="feature__text">{{ f.text }}</p>
            </div>
        </section>

        <section class="info">
            <div id="how-it-works" class="info__block">
                <h2>How it works</h2>
                <p>
                    Once the year wraps up, we tally up public activity from every WikiOasis wiki: edits, new pages,
                    uploads and logged actions. Sign in with your WikiOasis account and we'll match it to your
                    contributions and play them back as a short story. Tap to skip ahead, hold to pause, and share your
                    card at the end.
                </p>
            </div>
            <div id="privacy" class="info__block">
                <h2>Privacy</h2>
                <p>
                    Wrapped only uses information that's already public on the wikis: your contribution history and
                    public logs. Signing in just confirms who you are. We can't edit, post or see anything private,
                    and your share card is made on your own device. You can revoke access at any time from
                    Special:OAuthManageMyGrants.
                </p>
            </div>
        </section>
      </div>
    </div>
</template>

<style scoped>
.landing {
    position: relative;
    min-height: 100vh;
    overflow: hidden;
}

/* The decorative rings and phones are positioned against this 1280px
   column (as in the Figma frame) but can spill past it on wide screens. */
.landing__inner {
    position: relative;
    max-width: 1280px;
    margin: 0 auto;
    padding: 0 64px 64px;
}

/* ---- Rings ---- */
.rings {
    position: absolute;
    inset: 0;
    pointer-events: none;
}

.ring {
    position: absolute;
    border: 1px solid;
    border-radius: 50%;
}
.ring--1 {
    left: 860px;
    top: 200px;
    width: 420px;
    height: 420px;
    border-color: rgba(15, 181, 162, 0.35);
}
.ring--2 {
    left: 760px;
    top: 100px;
    width: 620px;
    height: 620px;
    border-color: rgba(15, 181, 162, 0.22);
}
.ring--3 {
    left: 650px;
    top: -10px;
    width: 840px;
    height: 840px;
    border-color: rgba(15, 181, 162, 0.13);
}
.ring--4 {
    left: 530px;
    top: -130px;
    width: 1080px;
    height: 1080px;
    border-color: rgba(15, 181, 162, 0.07);
}

/* ---- Nav ---- */
.nav {
    position: relative;
    display: flex;
    align-items: center;
    justify-content: space-between;
    height: 84px;
}

.nav__links {
    display: flex;
    gap: 32px;
}

.nav__links a {
    font-size: 15px;
    font-weight: 600;
    color: var(--mist);
    text-decoration: none;
    transition: color 0.2s ease;
}

.nav__links a:hover {
    color: var(--cream);
}

/* ---- Hero ---- */
.hero {
    position: relative;
    display: flex;
    min-height: 544px;
}

.hero__copy {
    position: relative;
    z-index: 1;
    width: 640px;
    padding-top: 24px;
}

.hero__error {
    display: inline-block;
    margin-bottom: 16px;
    padding: 10px 16px;
    border-radius: 12px;
    background: rgba(255, 120, 100, 0.12);
    color: #ffb4a6;
    font-size: 15px;
}

.hero__title {
    max-width: 600px;
    padding-top: 20px;
    font-size: 76px;
    font-weight: 800;
    line-height: 0.95;
    letter-spacing: -0.045em;
}

.hero__lede {
    max-width: 520px;
    padding: 20px 0 30px;
    font-size: 20px;
    line-height: 29px;
    color: var(--mist);
}

.hero__cta {
    display: flex;
    align-items: center;
    gap: 24px;
    flex-wrap: wrap;
}

.btn {
    display: inline-flex;
    align-items: center;
    height: 60px;
    padding: 0 30px 0 22px;
    border-radius: 999px;
    background: var(--teal);
    color: var(--ink);
    font-size: 18px;
    font-weight: 800;
    text-decoration: none;
    transition:
        transform 0.15s ease,
        background-color 0.2s ease,
        box-shadow 0.2s ease;
}

.btn:hover {
    background: #19c4b0;
    box-shadow: 0 10px 30px rgba(15, 181, 162, 0.3);
}

.btn:active {
    transform: scale(0.98);
}

.hero__demo {
    font-size: 15px;
    font-weight: 600;
    color: var(--mist);
}

.hero__demo:hover {
    color: var(--cream);
}

.hero__fine {
    max-width: 500px;
    padding-top: 18px;
    font-size: 14px;
    line-height: 21px;
    color: var(--mist);
}

.hero__fine strong {
    color: var(--cream);
}

.linkish {
    padding: 0;
    border: 0;
    background: none;
    color: var(--teal);
    font-weight: 600;
    cursor: pointer;
}

/* ---- Phones ---- */
.phones {
    position: absolute;
    left: 784px;
    top: 22px;
    width: 420px;
    height: 640px;
    pointer-events: none;
}

.phone {
    position: absolute;
    overflow: hidden;
}

.phone--back {
    left: 32px;
    top: 14px;
    width: 260px;
    height: 540px;
    padding: 22px 20px;
    border: 1px solid var(--ink-line);
    border-radius: 40px;
    background: var(--ink-raised);
    transform: rotate(-7deg);
    animation: phone-in-back 1.1s var(--ease-out) both 0.2s;
}

.phone--front {
    left: 115px;
    top: 100px;
    width: 290px;
    height: 600px;
    padding: 24px 22px;
    border-radius: 44px;
    background: var(--teal);
    color: var(--ink);
    box-shadow: 0 30px 80px rgba(0, 0, 0, 0.45);
    transform: rotate(5deg);
    animation: phone-in-front 1.1s var(--ease-out) both 0.35s;
}

@keyframes phone-in-back {
    from {
        opacity: 0;
        transform: rotate(-2deg) translateY(40px);
    }
}

@keyframes phone-in-front {
    from {
        opacity: 0;
        transform: rotate(0deg) translateY(60px);
    }
}

.phone__bars {
    display: flex;
    gap: 3px;
}

.phone__bars i {
    flex: 1;
    height: 3px;
    border-radius: 2px;
}

.phone__bars--light i {
    background: rgba(255, 253, 248, 0.28);
}
.phone__bars--light i.on {
    background: var(--cream);
}
.phone__bars--dark i {
    background: rgba(20, 28, 27, 0.22);
}
.phone__bars--dark i.on {
    background: var(--ink);
}

.phone__owl {
    padding-top: 50px;
    font-size: 34px;
    font-weight: 800;
    line-height: 1;
    letter-spacing: -0.035em;
}

.phone__chart {
    display: flex;
    align-items: flex-end;
    gap: 5px;
    height: 220px;
    padding-top: 60px;
}

.phone__chart i {
    flex: 1;
    border-radius: 4px;
    background: var(--ink-line);
}

.phone__chart i.peak {
    background: var(--teal);
}

.phone__lead {
    padding-top: 150px;
    font-size: 22px;
    font-weight: 600;
}

.phone__number {
    margin: 6px 0 0 -3px;
    font-size: 104px;
    font-weight: 800;
    line-height: 0.9;
    letter-spacing: -0.055em;
}

.phone__unit {
    padding-top: 8px;
    font-size: 26px;
    font-weight: 800;
    letter-spacing: -0.02em;
}

/* ---- Features ---- */
.features {
    position: relative;
    display: flex;
    gap: 40px;
    max-width: 740px;
}

.feature {
    flex: 1;
    padding-top: 18px;
    border-top: 1px solid var(--ink-line);
}

.feature__title {
    padding-top: 15px;
    font-size: 17px;
    font-weight: 800;
}

.feature__text {
    padding-top: 4px;
    font-size: 15px;
    line-height: 21px;
    color: var(--mist);
}

/* ---- Info ---- */
.info {
    position: relative;
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 40px;
    max-width: 1000px;
    margin-top: 120px;
}

.info__block {
    scroll-margin-top: 40px;
}

.info h2 {
    font-size: 28px;
    font-weight: 800;
    letter-spacing: -0.02em;
}

.info p {
    padding-top: 12px;
    font-size: 16px;
    line-height: 1.6;
    color: var(--mist);
}

/* ---- Smaller screens ---- */
@media (max-width: 1180px) {
    .phones {
        left: auto;
        right: -60px;
        transform: scale(0.85);
        transform-origin: top right;
    }
    .hero__copy {
        width: 560px;
    }
    .ring {
        transform: translateX(-120px);
    }
}

@media (max-width: 960px) {
    .landing__inner {
        padding: 0 32px 48px;
    }
    .phones,
    .rings {
        display: none;
    }
    .hero {
        min-height: 0;
        padding-bottom: 56px;
    }
    .hero__copy {
        width: auto;
    }
}

@media (max-width: 640px) {
    .landing__inner {
        padding: 0 20px 40px;
    }
    .nav {
        height: 72px;
    }
    .nav__links {
        gap: 20px;
    }
    .nav__links a {
        font-size: 14px;
    }
    .hero__title {
        font-size: 52px;
        letter-spacing: -0.04em;
    }
    .hero__lede {
        font-size: 18px;
        line-height: 1.45;
    }
    .btn {
        width: 100%;
        justify-content: center;
        padding: 0 24px;
    }
    .hero__cta {
        gap: 14px;
        justify-content: center;
    }
    .features {
        flex-direction: column;
        gap: 24px;
    }
    .info {
        grid-template-columns: 1fr;
        margin-top: 64px;
    }
}
</style>
