<script lang="ts">
// Shared across every mount, so the greeting only appears once per page load
// even though the layout is re-created on each Inertia navigation.
let greetingSeen = false;
</script>

<script setup lang="ts">
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';

interface Flake {
    id: number;
    left: number;
    size: number;
    duration: number;
    delay: number;
    drift: number;
    opacity: number;
}

// :always="true" previews the decorations outside the season.
// :sleigh="false" and :tree="false" switch those pieces off.
const props = withDefaults(defineProps<{ always?: boolean; sleigh?: boolean; tree?: boolean }>(), {
    always: false,
    sleigh: true,
    tree: true,
});

// Shows from 1 December to 5 January, then switches itself off.
const inSeason = computed(() => {
    const now = new Date();
    return props.always || now.getMonth() === 11 || (now.getMonth() === 0 && now.getDate() <= 5);
});

const flakes = ref<Flake[]>([]);

// Draped string lights across the top
const bulbColors = ['#ef4444', '#fbbf24', '#22c55e', '#3b82f6'];
const baubleColors = ['#dc2626', '#f59e0b', '#2563eb'];
const swags = Array.from({ length: 18 }, (_, index) => index);

function bulbStyle(swag: number, slot: number): Record<string, string> {
    const color = bulbColors[(swag * 3 + slot) % bulbColors.length];
    return { backgroundColor: color, color, animationDelay: `${((swag + slot) % 4) * 0.45}s` };
}

// Reindeer team pulling the sleigh (x positions inside the 640x130 scene)
const deer = [
    { x: 290, nose: false, delay: 0 },
    { x: 400, nose: false, delay: 0.25 },
    { x: 510, nose: true, delay: 0.5 },
];
const sparks = [
    { x: 84, y: 72, r: 3 },
    { x: 66, y: 78, r: 2.6 },
    { x: 50, y: 70, r: 2.2 },
    { x: 36, y: 80, r: 1.8 },
    { x: 24, y: 74, r: 1.5 },
    { x: 12, y: 82, r: 1.2 },
    { x: 60, y: 64, r: 1.6 },
];

// Tree lights (x, y inside the 120x160 tree)
const treeLights = [
    { x: 52, y: 30, c: '#ef4444' },
    { x: 68, y: 40, c: '#fbbf24' },
    { x: 48, y: 54, c: '#60a5fa' },
    { x: 72, y: 58, c: '#f472b6' },
    { x: 44, y: 78, c: '#fbbf24' },
    { x: 64, y: 72, c: '#ef4444' },
    { x: 78, y: 88, c: '#60a5fa' },
    { x: 52, y: 92, c: '#f472b6' },
    { x: 36, y: 110, c: '#ef4444' },
    { x: 60, y: 104, c: '#fbbf24' },
    { x: 82, y: 116, c: '#60a5fa' },
    { x: 48, y: 128, c: '#f472b6' },
    { x: 72, y: 130, c: '#ef4444' },
    { x: 94, y: 128, c: '#fbbf24' },
    { x: 26, y: 128, c: '#60a5fa' },
];

const showGreeting = ref(!greetingSeen);
greetingSeen = true;
let greetingTimer: ReturnType<typeof setTimeout> | undefined;

onMounted(() => {
    if (!inSeason.value) return;

    // Created on the client only, so random values never cause a render mismatch.
    flakes.value = Array.from({ length: 36 }, (_, id) => ({
        id,
        left: Math.random() * 100,
        size: 3 + Math.random() * 4,
        duration: 9 + Math.random() * 10,
        delay: -Math.random() * 18,
        drift: Math.random() * 80 - 40,
        opacity: 0.55 + Math.random() * 0.4,
    }));

    if (showGreeting.value) {
        greetingTimer = setTimeout(() => (showGreeting.value = false), 8000);
    }
});

onBeforeUnmount(() => clearTimeout(greetingTimer));

function flakeStyle(flake: Flake): Record<string, string | number> {
    return {
        left: `${flake.left}%`,
        width: `${flake.size}px`,
        height: `${flake.size}px`,
        opacity: flake.opacity,
        animationDuration: `${flake.duration}s`,
        animationDelay: `${flake.delay}s`,
        '--drift': `${flake.drift}px`,
    };
}
</script>

<template>
    <!-- Purely decorative: never blocks clicks (only the greeting pill is clickable to dismiss it) -->
    <div v-if="inSeason" class="pointer-events-none fixed inset-0 z-40 overflow-hidden" aria-hidden="true">
        <!-- Draped string lights with a few hanging baubles -->
        <div class="xm-garland absolute inset-x-0 top-0 flex">
            <div v-for="swag in swags" :key="swag" class="xm-swag">
                <span v-if="swag % 3 === 1" class="xm-bauble">
                    <span class="xm-bauble-ball" :style="{ backgroundColor: baubleColors[Math.floor(swag / 3) % 3] }"></span>
                </span>
                <span class="xm-bulb xm-bulb-left" :style="bulbStyle(swag, 0)"></span>
                <span class="xm-bulb xm-bulb-mid" :style="bulbStyle(swag, 1)"></span>
                <span class="xm-bulb xm-bulb-right" :style="bulbStyle(swag, 2)"></span>
            </div>
        </div>

        <!-- Snow -->
        <span v-for="flake in flakes" :key="flake.id" class="xm-flake" :style="flakeStyle(flake)"></span>

        <!-- Santa's sleigh and reindeer fly across every minute or so -->
        <div v-if="sleigh" class="xm-flyer absolute left-0 top-[11vh] w-[340px] sm:w-[440px] lg:w-[500px]">
            <svg viewBox="0 0 640 130" class="xm-bob h-auto w-full" role="presentation">
                <!-- Magic dust trail -->
                <circle v-for="(spark, index) in sparks" :key="index" class="xm-spark" :cx="spark.x" :cy="spark.y" :r="spark.r" fill="#fde68a" :style="{ animationDelay: `${index * 0.2}s` }" />

                <!-- Sleigh -->
                <g transform="translate(86 22)">
                    <g transform="translate(0 18)">
                        <ellipse cx="26" cy="34" rx="15" ry="14" fill="#8d5a2b" />
                        <path d="M20 22 Q26 16 32 22" stroke="#f5b301" stroke-width="3" fill="none" />
                        <circle cx="74" cy="34" r="16" fill="#c62828" />
                        <circle cx="74" cy="12" r="8" fill="#f7d3b5" />
                        <path d="M66 14 Q74 32 82 14 Q74 18 66 14 Z" fill="#fff" />
                        <path d="M65 8 Q66 -10 80 -10 Q88 -8 92 0 L83 8 Z" fill="#c62828" />
                        <rect x="63" y="5" width="22" height="5" rx="2.5" fill="#fff" />
                        <circle cx="92" cy="0" r="4.2" fill="#fff" />
                        <circle cx="71" cy="11" r="1" fill="#333" />
                        <circle cx="77" cy="11" r="1" fill="#333" />
                        <rect x="96" y="28" width="13" height="12" fill="#1565c0" />
                        <path d="M102.5 28 V40 M96 34 H109" stroke="#f5b301" stroke-width="2" />
                        <rect x="112" y="31" width="12" height="9" fill="#2e7d32" />
                        <path d="M118 31 V40" stroke="#f5b301" stroke-width="2" />
                        <path
                            d="M8 26 Q2 26 4 38 L16 66 L152 66 L162 42 Q146 36 128 36 L38 36 Q34 26 8 26 Z"
                            fill="#c62828"
                            stroke="#f5b301"
                            stroke-width="2"
                        />
                        <path d="M16 56 L154 56" stroke="#f5b301" stroke-width="2" />
                        <path d="M84 28 L128 24" stroke="#c62828" stroke-width="6" stroke-linecap="round" />
                        <circle cx="129" cy="24" r="3.2" fill="#fff" />
                        <path d="M6 82 L140 82 Q166 82 164 60" stroke="#d4a017" stroke-width="4" fill="none" stroke-linecap="round" />
                        <path d="M34 82 L38 66 M112 82 L114 66" stroke="#d4a017" stroke-width="3" />
                    </g>
                </g>

                <!-- Reins -->
                <g stroke="#f5b301" stroke-width="1.6" fill="none">
                    <path d="M215 64 Q270 86 335 76" />
                    <path d="M340 76 Q380 86 445 76" />
                    <path d="M450 76 Q490 86 555 76" />
                </g>

                <!-- Reindeer (the lead one has a glowing red nose) -->
                <g v-for="(d, index) in deer" :key="index" :transform="`translate(${d.x} 18)`">
                    <g class="xm-deer" :style="{ animationDelay: `${d.delay}s` }">
                        <g stroke="#7a4a2b" stroke-width="4" stroke-linecap="round" fill="none">
                            <path d="M54 56 L72 78" />
                            <path d="M48 58 L58 84" />
                            <path d="M28 58 L12 78" />
                            <path d="M34 60 L24 84" />
                        </g>
                        <ellipse cx="40" cy="48" rx="28" ry="13" fill="#9a6340" />
                        <ellipse cx="12" cy="42" rx="4" ry="3" fill="#fff" />
                        <path d="M60 44 L76 24 L86 30 L70 56 Z" fill="#9a6340" />
                        <ellipse cx="86" cy="27" rx="11" ry="6.5" transform="rotate(25 86 27)" fill="#a56b45" />
                        <ellipse cx="79" cy="19" rx="2.5" ry="5" transform="rotate(-25 79 19)" fill="#7a4a2b" />
                        <path
                            d="M83 20 L79 5 M79 11 L72 7 M79 6 L81 -2 M86 19 L91 7 M90 10 L96 8"
                            stroke="#6b4226"
                            stroke-width="2.2"
                            stroke-linecap="round"
                            fill="none"
                        />
                        <circle cx="88" cy="25" r="1.4" fill="#222" />
                        <path d="M50 35 L46 61" stroke="#c62828" stroke-width="3" fill="none" />
                        <circle cx="67" cy="44" r="3" fill="#f5b301" />
                        <template v-if="d.nose">
                            <circle class="xm-nose" cx="97" cy="32" r="7" fill="#ef4444" opacity="0.35" />
                            <circle cx="97" cy="32" r="3.4" fill="#ef4444" />
                        </template>
                    </g>
                </g>
            </svg>
        </div>

        <!-- Christmas tree with twinkling lights (bottom-right corner) -->
        <svg v-if="tree" viewBox="0 0 120 160" class="absolute bottom-0 right-3 hidden w-20 sm:block md:w-24" role="presentation">
            <ellipse cx="60" cy="152" rx="56" ry="6" fill="#cfe0f3" opacity="0.85" />
            <rect x="52" y="136" width="16" height="14" fill="#6b4226" />
            <polygon points="60,70 14,138 106,138" fill="#1f7a3d" />
            <polygon points="60,38 24,100 96,100" fill="#2a9250" />
            <polygon points="60,10 34,66 86,66" fill="#35a85c" />
            <polygon
                class="xm-star"
                points="60,0.5 62.6,7.5 69.9,7.8 64.2,12.4 66.1,19.5 60,15.5 53.9,19.5 55.8,12.4 50.1,7.8 57.4,7.5"
                fill="#fbbf24"
            />
            <circle
                v-for="(light, index) in treeLights"
                :key="index"
                class="xm-tree-light"
                :cx="light.x"
                :cy="light.y"
                r="2.6"
                :fill="light.c"
                :style="{ animationDelay: `${(index % 5) * 0.3}s` }"
            />
            <rect x="4" y="136" width="22" height="16" fill="#c62828" />
            <path d="M15 136 V152 M4 144 H26" stroke="#f5b301" stroke-width="2.5" />
            <rect x="94" y="140" width="20" height="12" fill="#1565c0" />
            <path d="M104 140 V152 M94 146 H114" stroke="#f5b301" stroke-width="2.5" />
        </svg>

        <!-- Greeting (fades after a few seconds, click to dismiss) -->
        <Transition leave-active-class="transition duration-500" leave-to-class="opacity-0 translate-y-2">
            <button
                v-if="showGreeting"
                type="button"
                class="pointer-events-auto absolute bottom-4 left-1/2 -translate-x-1/2 rounded-full bg-farm-primary/95 px-4 py-2 text-xs font-medium text-white shadow-lg"
                @click="showGreeting = false"
            >
                Merry Christmas from Muhoko Dairy Farm
            </button>
        </Transition>
    </div>
</template>

<style scoped>
/* ---------- Garland ---------- */
.xm-garland {
    --swag-h: clamp(12px, 1.1vw, 22px);
}

.xm-swag {
    position: relative;
    flex: 1;
    height: var(--swag-h);
    border-bottom: 2px solid rgb(34 120 60 / 0.75);
    border-radius: 0 0 50% 50% / 0 0 100% 100%;
}

.xm-bulb {
    position: absolute;
    width: 7px;
    height: 10px;
    border-radius: 50% 50% 50% 50% / 60% 60% 40% 40%;
    box-shadow: 0 0 8px 1px currentColor;
    transform: translateX(-50%);
    animation: xm-twinkle 1.8s ease-in-out infinite;
}

.xm-bulb-left {
    left: 18%;
    bottom: calc(var(--swag-h) * 0.232 - 7px);
}

.xm-bulb-mid {
    left: 50%;
    bottom: -8px;
}

.xm-bulb-right {
    left: 82%;
    bottom: calc(var(--swag-h) * 0.232 - 7px);
}

.xm-bauble {
    position: absolute;
    top: 0;
    left: 0;
    width: 0;
}

.xm-bauble::before {
    content: '';
    position: absolute;
    left: 0;
    top: 0;
    width: 1px;
    height: 12px;
    background: rgb(184 134 11 / 0.85);
}

.xm-bauble-ball {
    position: absolute;
    left: -6px;
    top: 11px;
    width: 12px;
    height: 12px;
    border-radius: 9999px;
    box-shadow:
        inset -2px -2px 3px rgb(0 0 0 / 0.25),
        inset 2px 2px 2px rgb(255 255 255 / 0.45),
        0 1px 3px rgb(0 0 0 / 0.3);
}

/* ---------- Snow ---------- */
/* Light blue with a soft edge so the flakes show on both the pale pages and the dark sidebar */
.xm-flake {
    position: absolute;
    top: 0;
    border-radius: 9999px;
    background: #dbeafe;
    box-shadow: 0 0 3px rgb(59 130 246 / 0.5);
    animation-name: xm-fall;
    animation-timing-function: linear;
    animation-iteration-count: infinite;
}

/* ---------- Sleigh ---------- */
/* Crosses the screen in about 18s, then rests off-screen until the next pass (60s cycle) */
.xm-flyer {
    animation: xm-fly 60s linear 3s infinite;
    transform: translate3d(-600px, 0, 0);
    filter: drop-shadow(0 6px 6px rgb(15 40 80 / 0.25));
}

.xm-bob {
    animation: xm-bob 2.6s ease-in-out infinite;
}

.xm-deer {
    animation: xm-gallop 0.7s ease-in-out infinite alternate;
}

.xm-spark {
    animation: xm-twinkle 1.1s ease-in-out infinite;
}

.xm-nose {
    animation: xm-glow 1.4s ease-in-out infinite;
}

/* ---------- Tree ---------- */
.xm-tree-light {
    animation: xm-twinkle 1.6s ease-in-out infinite;
}

.xm-star {
    animation: xm-glow 2s ease-in-out infinite;
}

/* ---------- Keyframes ---------- */
@keyframes xm-fall {
    from {
        transform: translate3d(0, -10vh, 0);
    }
    to {
        transform: translate3d(var(--drift), 110vh, 0);
    }
}

@keyframes xm-twinkle {
    0%,
    100% {
        opacity: 1;
    }
    50% {
        opacity: 0.35;
    }
}

@keyframes xm-glow {
    0%,
    100% {
        opacity: 1;
    }
    50% {
        opacity: 0.45;
    }
}

@keyframes xm-fly {
    0% {
        transform: translate3d(-600px, 0, 0);
    }
    30%,
    100% {
        transform: translate3d(100vw, 0, 0);
    }
}

@keyframes xm-bob {
    0%,
    100% {
        transform: translateY(0) rotate(0deg);
    }
    50% {
        transform: translateY(-10px) rotate(-1.5deg);
    }
}

@keyframes xm-gallop {
    from {
        transform: translateY(0);
    }
    to {
        transform: translateY(-5px);
    }
}

@media (prefers-reduced-motion: reduce) {
    .xm-flake,
    .xm-flyer {
        display: none;
    }

    .xm-bulb,
    .xm-tree-light,
    .xm-star {
        animation: none;
    }
}
</style>