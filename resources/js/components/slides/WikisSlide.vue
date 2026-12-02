<script setup>
defineProps({ data: Object, year: Number });
</script>

<template>
    <div class="slide-body wikis">
        <p class="eyebrow rise" style="--i: 0">Your wikis</p>
        <h2 class="headline wikis__title rise" style="--i: 1">{{ data.title }}</h2>

        <article class="wikis__top rise" style="--i: 2">
            <p class="wikis__badge">#1 · Your home wiki</p>
            <p class="wikis__name">{{ data.top.name }}</p>
            <p class="wikis__detail">{{ data.top.detail }}</p>
            <div class="wikis__track wikis__track--top">
                <div class="wikis__fill wikis__fill--top" />
            </div>
        </article>

        <ol class="wikis__list" start="2">
            <li v-for="(wiki, i) in data.others" :key="wiki.name" class="wikis__row rise" :style="{ '--i': 3 + i }">
                <span class="wikis__rank">{{ i + 2 }}</span>
                <div class="wikis__info">
                    <div class="wikis__line">
                        <span class="wikis__row-name">{{ wiki.name }}</span>
                        <span class="wikis__count">{{ wiki.edits.toLocaleString('en-GB') }}</span>
                    </div>
                    <div class="wikis__track">
                        <div class="wikis__fill" :style="{ width: `${wiki.ratio * 100}%`, '--i': i }" />
                    </div>
                </div>
            </li>
        </ol>

        <div class="spacer" />
        <p v-if="data.rest" class="wikis__rest rise" style="--i: 8">{{ data.rest }}</p>
    </div>
</template>

<style scoped>
.wikis {
    --accent: var(--teal-deep);
    --heading: var(--ink);
    color: var(--ink);
}

.wikis__title {
    padding: 14px 0 22px;
    font-size: 46px;
    line-height: 1;
    letter-spacing: -0.035em;
}

.wikis__top {
    padding: 20px 22px 22px;
    border-radius: 24px;
    background: var(--ink);
}

.wikis__badge {
    font-size: 13px;
    font-weight: 700;
    color: var(--teal);
}

.wikis__name {
    padding-top: 6px;
    font-size: 26px;
    font-weight: 800;
    letter-spacing: -0.02em;
    color: var(--cream);
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
}

.wikis__detail {
    padding-top: 2px;
    font-size: 15px;
    color: var(--mist);
}

.wikis__track {
    height: 5px;
    margin-top: 8px;
    border-radius: 3px;
    background: rgba(20, 28, 27, 0.08);
    overflow: hidden;
}

.wikis__track--top {
    height: 8px;
    margin-top: 16px;
    border-radius: 4px;
    background: var(--ink-line);
}

.wikis__fill {
    height: 100%;
    border-radius: inherit;
    background: var(--teal-deep);
    transform-origin: left;
    animation: fill-in 1s var(--ease-out) both;
    animation-delay: calc(var(--i, 0) * 90ms + 600ms);
}

.wikis__fill--top {
    width: 100%;
    background: var(--teal);
    animation-delay: 400ms;
}

@keyframes fill-in {
    from {
        transform: scaleX(0);
    }
}

.wikis__list {
    margin: 0;
    padding: 10px 0 0;
    list-style: none;
}

.wikis__row {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 12px 0;
    border-bottom: 1px solid rgba(20, 28, 27, 0.12);
}

.wikis__rank {
    width: 22px;
    font-size: 15px;
    font-weight: 800;
    color: var(--teal-deep);
}

.wikis__info {
    flex: 1;
    min-width: 0;
}

.wikis__line {
    display: flex;
    justify-content: space-between;
    gap: 12px;
    font-size: 15px;
    font-weight: 600;
}

.wikis__row-name {
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
}

.wikis__count {
    color: var(--slate);
}

.wikis__rest {
    font-size: 14px;
    color: var(--slate);
}
</style>
