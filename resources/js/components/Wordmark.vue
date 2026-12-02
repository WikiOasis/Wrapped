<script setup>
import cream from '../../images/wordmark-cream.svg';
import creamLarge from '../../images/wordmark-cream-lg.svg';
import ink from '../../images/wordmark-ink.svg';

defineProps({
    tone: { type: String, default: 'cream' }, // 'cream' | 'ink'
    large: { type: Boolean, default: false },
});
</script>

<template>
    <img
        :src="large ? creamLarge : tone === 'ink' ? ink : cream"
        alt="WikiOasis"
        :class="['wordmark', { 'wordmark--large': large }]"
    />
</template>

<style scoped>
.wordmark {
    width: 80.24px;
    height: 14.74px;
}

.wordmark--large {
    width: 128.4px;
    height: 23.58px;
}
</style>
