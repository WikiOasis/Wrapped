<script setup>
import symbol from '../../../images/symbol.svg';
import arrow from '../../../images/arrow-right.svg';

defineProps({ data: Object, year: Number });
</script>

<template>
    <div class="slide-body intro">
        <div class="intro__art">
            <img :src="symbol" alt="" class="intro__symbol" />
        </div>

        <p class="intro__hello rise" style="--i: 1">Hey {{ data.user.name }},</p>
        <h1 class="headline intro__title rise" style="--i: 2">Your {{ year }} on WikiOasis.</h1>
        <p class="lede rise" style="--i: 3">Take two minutes to look back at your impact. Every edit, every wiki.</p>

        <div class="intro__cta rise" style="--i: 4">
            <span>Tap to start</span>
            <img :src="arrow" alt="" width="18" height="18" class="intro__arrow" />
        </div>
    </div>
</template>

<style scoped>
.intro__art {
    flex: 1 1 461px;
    min-height: 0;
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 50px 0 22px;
}

.intro__symbol {
    width: 232.91px;
    height: 296.96px;
    max-height: 100%;
    object-fit: contain;
    animation: float-in 1.1s var(--ease-out) both;
}

@keyframes float-in {
    from {
        opacity: 0;
        transform: translateY(24px) scale(0.92);
    }
    to {
        opacity: 1;
        transform: none;
    }
}

.intro__hello {
    font-size: 18px;
    font-weight: 600;
    color: var(--teal);
}

.intro__title {
    padding: 10px 0 16px;
    font-size: 60px;
    line-height: 57px;
    letter-spacing: -0.035em;
}

.intro__cta {
    display: flex;
    align-items: center;
    gap: 10px;
    padding-top: 28px;
    font-size: 14px;
    font-weight: 600;
}

.intro__arrow {
    animation: nudge 1.6s ease-in-out infinite 1.5s;
}

@keyframes nudge {
    0%,
    100% {
        transform: none;
    }
    50% {
        transform: translateX(4px);
    }
}
</style>
