<template>
    <div
        v-if="type && type !== 'none'"
        class="tl-animated-bg"
        :class="[`tl-animated-bg--${type}`, { 'tl-animated-bg--preview': preview }]"
        aria-hidden="true"
    >
        <template v-if="type === 'rain'">
            <i v-for="n in particleCount" :key="n" class="tl-rain-drop" :style="particleStyle(n)"></i>
            <i class="tl-rain-flash"></i>
        </template>
        <template v-else-if="type === 'blocks'">
            <i v-for="n in particleCount" :key="n" class="tl-floating-block" :style="particleStyle(n)"></i>
        </template>
        <template v-else-if="type === 'snow'">
            <i v-for="n in particleCount" :key="n" class="tl-snowflake" :style="particleStyle(n)">{{ symbols[(n - 1) % symbols.length] }}</i>
        </template>
        <template v-else-if="type === 'bubbles'">
            <i v-for="n in particleCount" :key="n" class="tl-bubble" :style="particleStyle(n)"><b></b></i>
        </template>
        <template v-else-if="type === 'drops'">
            <i v-for="n in particleCount" :key="n" class="tl-color-drop" :style="particleStyle(n)"></i>
        </template>
    </div>
</template>

<script>
export default {
    name: 'TapLinkAnimatedBackground',
    props: {
        type: { type: String, default: 'none' },
        preview: { type: Boolean, default: false },
    },
    data() {
        return { symbols: ['❄', '✦', '❅', '✧', '✼', '❉'] }
    },
    computed: {
        particleCount() {
            return ({ rain: 110, blocks: 22, snow: 34, bubbles: 26, drops: 72 })[this.type] || 0
        },
    },
    methods: {
        particleStyle(index) {
            // Deterministic pseudo-random layout: stable between renders and no runtime timers.
            const seed = (n, k = 1) => {
                const x = Math.sin(index * 127.1 + n * 311.7 + k * 74.7) * 43758.5453
                return x - Math.floor(x)
            }
            const x = seed(1) * 100
            const delay = seed(2) * -18
            const duration = 7 + seed(3) * 13
            const size = 5 + seed(4) * 19
            const drift = (seed(5) - .5) * 150
            return {
                '--x': `${x.toFixed(2)}%`,
                '--delay': `${delay.toFixed(2)}s`,
                '--duration': `${duration.toFixed(2)}s`,
                '--size': `${size.toFixed(1)}px`,
                '--drift': `${drift.toFixed(1)}px`,
                '--alpha': (0.25 + seed(6) * .65).toFixed(2),
                '--rotation': `${Math.round(seed(7) * 360)}deg`,
                '--hue': `${Math.round(seed(8) * 300)}deg`,
            }
        },
    },
}
</script>
