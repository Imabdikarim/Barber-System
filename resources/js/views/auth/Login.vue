<script setup>
import { onMounted, onUnmounted, ref } from 'vue';
import AdminIcon from '../../components/AdminIcon.vue';
import BrandMark from '../../components/BrandMark.vue';
import heroPhoto from "./img.png"

const { loginUrl, csrfToken, loginError, oldEmail } = document.getElementById('app').dataset;
const email = ref(oldEmail || '');
const showPassword = ref(false);
const submitting = ref(false);
const page = ref(null);

// Heading is split into words/letters so each letter can rise into place.
const headingWords = 'Admin sign in'.split(' ').map((word, w, all) => {
    const before = all.slice(0, w).join('').length;
    return { chars: word.split('').map((char, i) => ({ char, index: before + i })) };
});

// Dust motes drifting through the light. Deterministic, so every load looks the same.
const motes = Array.from({ length: 22 }, (_, i) => ({
    x: 6 + ((i * 41) % 86),
    size: 2 + ((i * 7) % 4),
    duration: 14 + ((i * 5) % 12),
    delay: -((i * 3.7) % 20),
    sway: ((i % 2 ? 1 : -1) * (14 + ((i * 11) % 28))),
}));

function submit(event) {
    if (submitting.value) {
        event.preventDefault();
        return;
    }

    submitting.value = true;
}

function resetSubmitting() {
    submitting.value = false;
}

// Parallax: the room shifts slightly as the mouse moves.
let frame = 0;
const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)');

function onPointerMove(event) {
    if (event.pointerType !== 'mouse' || reduceMotion.matches || !page.value) return;

    const { clientX, clientY } = event;
    cancelAnimationFrame(frame);
    frame = requestAnimationFrame(() => {
        const el = page.value;
        if (!el) return;
        el.style.setProperty('--px', (clientX / window.innerWidth - 0.5).toFixed(3));
        el.style.setProperty('--py', (clientY / window.innerHeight - 0.5).toFixed(3));
    });
}

onMounted(() => {
    window.addEventListener('pageshow', resetSubmitting);
    window.addEventListener('pointermove', onPointerMove, { passive: true });
});

onUnmounted(() => {
    window.removeEventListener('pageshow', resetSubmitting);
    window.removeEventListener('pointermove', onPointerMove);
    cancelAnimationFrame(frame);
});
</script>

<template>
    <main ref="page" class="login-page">
        <div class="login-hero">
            <div class="login-photo-wrap">
                <img class="login-photo" :src="heroPhoto" alt="" fetchpriority="high">
                <img class="login-bloom login-bloom--warm" :src="heroPhoto" alt="" aria-hidden="true">
                <img class="login-bloom login-bloom--neon" :src="heroPhoto" alt="" aria-hidden="true">
                <img class="login-bloom login-bloom--glint" :src="heroPhoto" alt="" aria-hidden="true">
            </div>

            <span class="login-glow login-glow--sconce" aria-hidden="true"></span>
            <span class="login-glow login-glow--mirror" aria-hidden="true"></span>
            <span class="login-glow login-glow--shelf" aria-hidden="true"></span>
            <span class="login-beam" aria-hidden="true"></span>

            <div class="login-motes" aria-hidden="true">
                <span
                    v-for="(mote, i) in motes"
                    :key="i"
                    class="login-mote"
                    :style="{
                        '--x': mote.x + '%',
                        '--size': mote.size + 'px',
                        '--duration': mote.duration + 's',
                        '--delay': mote.delay + 's',
                        '--sway': mote.sway + 'px',
                    }"
                ></span>
            </div>

            <div class="login-brand"><BrandMark /></div>
        </div>

        <div class="login-panel">
            <div class="login-content">
                <h1 class="login-title" aria-label="Admin sign in">
                    <span
                        v-for="(word, w) in headingWords"
                        :key="w"
                        class="login-word"
                        aria-hidden="true"
                    >
                        <span class="login-char-mask" v-for="c in word.chars" :key="c.index">
                            <span class="login-char" :style="{ '--i': c.index }">{{ c.char }}</span>
                        </span>
                    </span>
                </h1>

                <form
                    class="login-form"
                    method="POST"
                    :action="loginUrl"
                    :aria-busy="submitting"
                    @submit="submit"
                >
                    <input type="hidden" name="_token" :value="csrfToken">

                    <label class="ma-field login-field login-reveal" for="admin-email">
                        <span>Email address</span>
                        <input
                            id="admin-email"
                            v-model="email"
                            type="email"
                            name="email"
                            placeholder="name@example.com"
                            autocomplete="username"
                            :aria-describedby="loginError ? 'login-error' : undefined"
                            required
                        >
                    </label>

                    <div class="ma-field login-field login-reveal">
                        <label for="admin-password">Password</label>

                        <div class="ma-password-field">
                            <input
                                id="admin-password"
                                :type="showPassword ? 'text' : 'password'"
                                name="password"
                                autocomplete="current-password"
                                :aria-describedby="loginError ? 'login-error' : undefined"
                                required
                            >
                            <button
                                class="ma-icon-button ma-password-toggle"
                                type="button"
                                aria-controls="admin-password"
                                :aria-label="showPassword ? 'Hide password' : 'Show password'"
                                @click="showPassword = !showPassword"
                            >
                                <AdminIcon
                                    :key="showPassword ? 'off' : 'on'"
                                    class="login-eye"
                                    :name="showPassword ? 'eyeOff' : 'eye'"
                                    :size="19"
                                />
                            </button>
                        </div>
                    </div>

                    <p v-if="loginError" id="login-error" class="ma-form-error login-error" role="alert">
                        {{ loginError }}
                    </p>

                    <button
                        class="ma-primary-button login-submit login-reveal"
                        type="submit"
                        :disabled="submitting"
                    >
                        <span class="login-submit-label">{{ submitting ? 'Signing in…' : 'Sign in' }}</span>
                    </button>
                </form>
            </div>
        </div>
    </main>
</template>

<style scoped>
.login-page {
    --login-bg: #15111d;
    --login-accent: #b58af8;
    --ma-ink: #faf5ff;
    --ma-muted: #b9aac8;
    --ma-field-border: #756484;
    --ma-surface: #1e1627;
    --ma-focus: #c4a0ff;
    --ma-purple: #7651ad;
    --ma-purple-soft: #30213c;
    --ma-accent-text: #e4ceff;
    --ma-error-line: #744354;
    --ma-error-surface: #412334;
    --ma-error-text: #ffb7ca;
    --login-ease: cubic-bezier(.2, .65, .25, 1);

    /* parallax state, updated from script */
    --px: 0;
    --py: 0;

    position: relative;
    display: grid;
    grid-template-columns: minmax(0, 55fr) minmax(0, 45fr);
    min-height: 100vh;
    min-height: 100svh;
    background: var(--login-bg);
    color: var(--ma-ink);
    color-scheme: dark;
    font: 1rem/1.5 var(--ma-font, system-ui, sans-serif);
}

.login-page *,
.login-page *::after {
    box-sizing: border-box;
}

.login-page :focus-visible {
    outline: 2px solid var(--ma-focus);
    outline-offset: 4px;
}

.login-page button,
.login-page input {
    font-family: inherit;
}

/* ---------- Hero ---------- */

.login-hero {
    position: relative;
    isolation: isolate;
    overflow: hidden;
    background: #241927;
}

/* The shop lights flicker on, then the room settles */
.login-hero::before {
    position: absolute;
    inset: 0;
    z-index: 3;
    background: #0d0813;
    content: '';
    pointer-events: none;
    animation: login-lights-on 1500ms steps(1, end) 150ms both;
}

.login-photo-wrap {
    position: absolute;
    inset: 0;
    transform: translate3d(calc(var(--px) * -16px), calc(var(--py) * -10px), 0);
    transition: transform 700ms var(--login-ease);
    animation: login-drift 28s ease-in-out 1s infinite alternate;
    will-change: transform;
}

.login-photo {
    position: absolute;
    inset: 0;
    width: 100%;
    height: 100%;
    object-fit: cover;
    object-position: 55% 52%;
    animation: login-photo-in 700ms var(--login-ease) both;
}

.login-hero::after {
    position: absolute;
    inset: 0;
    z-index: 2;
    background:
        linear-gradient(90deg, transparent 58%, var(--login-bg)),
        linear-gradient(180deg, #120c18b0 0%, transparent 38%);
    content: '';
    pointer-events: none;
}

.login-brand {
    position: absolute;
    z-index: 4;
    top: clamp(1.25rem, 3vw, 2.75rem);
    left: clamp(1.25rem, 3vw, 3.25rem);
}

/* Glows sit on the lamp, mirror and shelf in the photo */
.login-glow {
    --on: 1;
    position: absolute;
    z-index: 1;
    border-radius: 50%;
    mix-blend-mode: screen;
    pointer-events: none;
    opacity: 0;
    translate: -50% -50%;
}

.login-glow--sconce {
    top: 24%;
    left: 31%;
    width: 15rem;
    height: 20rem;
    background: radial-gradient(closest-side, #ffcf9a66, #ffb77a1f 55%, transparent);
    animation:
        login-glow-in 1800ms steps(1, end) 1000ms forwards,
        login-breathe 6s ease-in-out 2.8s infinite,
        login-warm-cycle 18s linear 3.2s infinite;
}

.login-glow--mirror {
    top: 30%;
    left: 8%;
    width: 22rem;
    height: 26rem;
    background: radial-gradient(closest-side, #ffd9b03d, transparent);
    animation:
        login-glow-in 1800ms steps(1, end) 1250ms forwards,
        login-breathe 7.5s ease-in-out 3.4s infinite,
        login-warm-cycle 18s linear 3.2s infinite;
}

.login-glow--shelf {
    top: 22%;
    left: 62%;
    width: 13rem;
    height: 20rem;
    background: radial-gradient(closest-side, #b58af86b, #8b5cf633 55%, transparent);
    animation:
        login-glow-in 1800ms steps(1, end) 1500ms forwards,
        login-breathe 5s ease-in-out 4s infinite,
        login-neon-flicker 18s linear 3.2s infinite,
        login-neon-clip 18s linear 3.2s infinite;
}

/*
 * Bloom layers: copies of the photo, pushed to high contrast so only the bright
 * parts (lamp, neon strips, window lights, chrome) survive, then blurred and
 * screen-blended over the photo. Animating them makes the real lights in the
 * picture dim, die and come back, wherever the photo is cropped.
 */
.login-bloom {
    --on: .7;
    position: absolute;
    inset: 0;
    width: 100%;
    height: 100%;
    object-fit: cover;
    object-position: 55% 52%;
    filter: contrast(2.6) brightness(.85) saturate(1.5) blur(7px);
    mix-blend-mode: screen;
    opacity: 0;
    pointer-events: none;
}

/* Left side: lamp and mirror. Flickers, dies, stutters back. */
.login-bloom--warm {
    -webkit-mask-image: linear-gradient(90deg, #000 0%, #000 40%, transparent 56%);
    mask-image: linear-gradient(90deg, #000 0%, #000 40%, transparent 56%);
    animation:
        login-bloom-in 1400ms ease-out 1800ms forwards,
        login-warm-cycle 18s linear 3.2s infinite;
}

/* Right side: neon shelf and windows. Shuts down top to bottom, powers up bottom to top. */
.login-bloom--neon {
    -webkit-mask-image: linear-gradient(90deg, transparent 44%, #000 60%, #000 100%);
    mask-image: linear-gradient(90deg, transparent 44%, #000 60%, #000 100%);
    animation:
        login-bloom-in 1400ms ease-out 2100ms forwards,
        login-neon-flicker 18s linear 3.2s infinite,
        login-neon-clip 18s linear 3.2s infinite;
}

/* A band of light that sweeps across the room and catches the chrome */
.login-bloom--glint {
    --on: .85;
    filter: contrast(2) brightness(1.15) saturate(1.3) blur(2px);
    -webkit-mask-image: linear-gradient(105deg, transparent 38%, #000 50%, transparent 62%);
    mask-image: linear-gradient(105deg, transparent 38%, #000 50%, transparent 62%);
    -webkit-mask-size: 300% 100%;
    mask-size: 300% 100%;
    -webkit-mask-repeat: no-repeat;
    mask-repeat: no-repeat;
    -webkit-mask-position: 100% 0;
    mask-position: 100% 0;
    animation: login-glint 9s ease-in-out 3.6s infinite;
}

/* Headlights passing outside the window */
.login-beam {
    position: absolute;
    z-index: 1;
    top: -20%;
    left: -25%;
    width: 16%;
    height: 140%;
    background: linear-gradient(90deg, transparent, #c9b0ff55, #ffe9d070, transparent);
    filter: blur(14px);
    mix-blend-mode: screen;
    opacity: 0;
    pointer-events: none;
    transform: skewX(-18deg);
    animation: login-beam 15s ease-in-out 5s infinite;
}

/* Dust drifting through the lamp light */
.login-motes {
    position: absolute;
    inset: 0;
    z-index: 1;
    overflow: hidden;
    pointer-events: none;
}

.login-mote {
    position: absolute;
    bottom: -10px;
    left: var(--x);
    width: var(--size);
    height: var(--size);
    border-radius: 50%;
    background: #ffe3c4;
    box-shadow: 0 0 8px 1px #ffcf9a88;
    opacity: 0;
    animation: login-mote var(--duration) linear var(--delay) infinite;
}

/* ---------- Panel ---------- */

.login-panel {
    position: relative;
    z-index: 1;
    display: grid;
    place-items: center;
    min-width: 0;
    padding: clamp(1.5rem, 4.5vw, 5rem);
}

.login-content {
    width: min(100%, 25rem);
}

.login-content h1 {
    position: relative;
    margin: 0 0 1.85rem;
    padding-bottom: .1em;
    font-size: clamp(2rem, 3.4vw, 3.15rem);
    font-weight: 760;
    line-height: 1.08;
    letter-spacing: -.055em;
}

/* Each letter rises out of a mask, one after another */
.login-word {
    display: inline-block;
    white-space: nowrap;
}

.login-word + .login-word {
    margin-left: .26em;
}

.login-char-mask {
    display: inline-block;
    overflow: hidden;
    padding: 0 .02em .12em;
    margin-bottom: -.12em;
    vertical-align: top;
}

.login-char {
    display: inline-block;
    animation: login-char-in 620ms var(--login-ease) both;
    animation-delay: calc(450ms + var(--i) * 38ms);
}

/* A razor-thin stroke draws itself under the heading */
.login-content h1::after {
    position: absolute;
    bottom: -.6rem;
    left: 0;
    width: 100%;
    height: 2px;
    border-radius: 2px;
    background: linear-gradient(90deg, var(--login-accent), #b58af800 80%);
    content: '';
    transform-origin: left;
    animation: login-rule 900ms var(--login-ease) 950ms both;
}

.login-form {
    display: grid;
    gap: 1.15rem;
}

/* Labels light up with the field they belong to */
.login-field > span,
.login-field > label {
    transition: color 200ms ease, transform 200ms var(--login-ease);
}

.login-field:focus-within > span,
.login-field:focus-within > label {
    color: var(--ma-accent-text);
    transform: translateX(3px);
}

.login-field input {
    min-height: 3.25rem;
    transition: border-color 150ms ease, box-shadow 250ms ease;
}

.login-field input:focus {
    border-color: var(--ma-focus);
    box-shadow: 0 0 0 3px #c4a0ff26, 0 0 24px #b58af82e;
}

.login-field input:focus-visible {
    outline-offset: 1px;
}

/* The eye pops in each time it changes */
.login-eye {
    animation: login-eye-pop 320ms var(--login-ease) both;
}

.ma-password-toggle {
    transition: transform 150ms ease, color 150ms ease;
}

.ma-password-toggle:hover {
    transform: scale(1.1);
}

.ma-password-toggle:active {
    transform: scale(.92);
}

/* Errors shake once so they are noticed */
.login-error {
    animation: login-shake 520ms cubic-bezier(.36, .07, .19, .97) 300ms both;
}

.login-submit {
    position: relative;
    overflow: hidden;
    min-height: 3.25rem;
    margin-top: .35rem;
    background: var(--login-accent);
    color: #1b1029;
    font-size: 1rem;
    transition: background-color 150ms ease, transform 150ms ease, box-shadow 250ms ease;
}

.login-submit-label {
    position: relative;
    z-index: 1;
}

/* A sheen of light slides across the button */
.login-submit::after {
    position: absolute;
    top: 0;
    left: -60%;
    width: 40%;
    height: 100%;
    background: linear-gradient(100deg, transparent, #ffffff66, transparent);
    content: '';
    pointer-events: none;
    transform: skewX(-20deg);
}

.login-submit:hover:not(:disabled) {
    background: #c8a5ff;
    box-shadow: 0 8px 30px #b58af84d;
}

.login-submit:hover:not(:disabled)::after {
    animation: login-sheen 700ms var(--login-ease) both;
}

.login-submit:active:not(:disabled) { transform: translateY(1px); }

.login-submit:disabled {
    cursor: wait;
    opacity: .9;
}

/* While signing in, the sheen loops */
.login-submit:disabled::after {
    animation: login-sheen 1100ms ease-in-out infinite;
}

.login-reveal {
    animation: login-reveal 380ms var(--login-ease) both;
    animation-delay: var(--login-delay, 0ms);
}

.login-brand {
    animation: login-brand-in 700ms var(--login-ease) 900ms both;
}

.login-field { --login-delay: 1000ms; }
.login-field + .login-field { --login-delay: 1100ms; }
.login-submit { --login-delay: 1200ms; }

/* ---------- Keyframes ---------- */

@keyframes login-photo-in {
    from { opacity: 0; transform: scale(1.04); }
    to { opacity: 1; transform: scale(1); }
}

@keyframes login-drift {
    from { scale: 1.07; translate: 0 0; }
    to { scale: 1.12; translate: -1.2% .8%; }
}

@keyframes login-lights-on {
    0%   { opacity: 1; }
    10%  { opacity: .55; }
    16%  { opacity: 1; }
    26%  { opacity: .35; }
    31%  { opacity: .9; }
    44%  { opacity: .2; }
    50%  { opacity: .7; }
    62%  { opacity: .05; }
    68%  { opacity: .4; }
    80%  { opacity: 0; }
    100% { opacity: 0; }
}

@keyframes login-glow-in {
    0%   { opacity: 0; }
    12%  { opacity: .9; }
    20%  { opacity: .2; }
    34%  { opacity: 1; }
    42%  { opacity: .5; }
    60%  { opacity: 1; }
    100% { opacity: 1; }
}

@keyframes login-breathe {
    0%, 100% { scale: 1; }
    50% { scale: 1.12; }
}

@keyframes login-bloom-in {
    from { opacity: 0; }
    to { opacity: var(--on); }
}

/* Lamp and mirror: a nervous flicker, a full outage, then a stuttering restart */
@keyframes login-warm-cycle {
    0%, 36%   { opacity: var(--on); }
    37%       { opacity: calc(var(--on) * .25); }
    38%       { opacity: var(--on); }
    39%       { opacity: calc(var(--on) * .1); }
    40.5%     { opacity: calc(var(--on) * .7); }
    42%, 52%  { opacity: 0; }
    53%       { opacity: calc(var(--on) * .5); }
    54%       { opacity: 0; }
    55.5%     { opacity: calc(var(--on) * .8); }
    56.5%     { opacity: calc(var(--on) * .2); }
    58%, 100% { opacity: var(--on); }
}

/* Neon shelf: floors die from the top down, then return from the bottom up */
@keyframes login-neon-clip {
    0%, 60% {
        clip-path: inset(0 0 0 0);
        animation-timing-function: steps(5, end);
    }
    68%, 80% {
        clip-path: inset(100% 0 0 0);
        animation-timing-function: steps(5, end);
    }
    88%, 100% { clip-path: inset(0 0 0 0); }
}

@keyframes login-neon-flicker {
    0%, 87%   { opacity: var(--on); }
    88%       { opacity: calc(var(--on) * .4); }
    89%       { opacity: var(--on); }
    90%       { opacity: calc(var(--on) * .55); }
    91%, 100% { opacity: var(--on); }
}

@keyframes login-glint {
    0%   { -webkit-mask-position: 100% 0; mask-position: 100% 0; opacity: 0; }
    5%   { opacity: var(--on); }
    35%  { -webkit-mask-position: 0% 0; mask-position: 0% 0; opacity: var(--on); }
    40%  { -webkit-mask-position: 0% 0; mask-position: 0% 0; opacity: 0; }
    100% { -webkit-mask-position: 100% 0; mask-position: 100% 0; opacity: 0; }
}

@keyframes login-beam {
    0%   { translate: 0 0; opacity: 0; }
    4%   { opacity: .6; }
    24%  { translate: 800% 0; opacity: .6; }
    28%, 100% { translate: 800% 0; opacity: 0; }
}

@keyframes login-mote {
    0%   { opacity: 0; transform: translate3d(0, 0, 0); }
    12%  { opacity: .85; }
    50%  { transform: translate3d(var(--sway), -50vh, 0); }
    88%  { opacity: .6; }
    100% { opacity: 0; transform: translate3d(calc(var(--sway) * -.6), -105vh, 0); }
}

@keyframes login-brand-in {
    from { opacity: 0; translate: -14px 0; }
    to { opacity: 1; translate: 0 0; }
}

@keyframes login-char-in {
    from { transform: translateY(110%) rotate(5deg); opacity: 0; }
    to { transform: translateY(0) rotate(0); opacity: 1; }
}

@keyframes login-rule {
    from { transform: scaleX(0); opacity: 0; }
    to { transform: scaleX(1); opacity: 1; }
}

@keyframes login-reveal {
    from { opacity: 0; translate: 0 9px; }
    to { opacity: 1; translate: 0 0; }
}

@keyframes login-sheen {
    from { left: -60%; }
    to { left: 130%; }
}

@keyframes login-eye-pop {
    0%   { transform: scale(.4) rotate(-25deg); opacity: 0; }
    70%  { transform: scale(1.15) rotate(4deg); opacity: 1; }
    100% { transform: scale(1) rotate(0); }
}

@keyframes login-shake {
    10%, 90% { transform: translateX(-1px); }
    20%, 80% { transform: translateX(3px); }
    30%, 50%, 70% { transform: translateX(-6px); }
    40%, 60% { transform: translateX(6px); }
}

/* ---------- Small screens ---------- */

@media (max-width: 48rem) {
    .login-page {
        grid-template-columns: minmax(0, 1fr);
        grid-template-rows: clamp(10rem, 30svh, 16rem) 1fr;
    }

    .login-hero::after {
        background: linear-gradient(180deg, #130d1988, transparent 40%, var(--login-bg));
    }

    .login-photo,
    .login-bloom { object-position: 53% 56%; }

    /* The glows are placed for the wide crop, so they are dropped here */
    .login-glow { display: none; }

    .login-panel { place-items: start center; padding: 1.2rem 1.4rem 2.5rem; }
    .login-content h1 { margin-bottom: 1.35rem; }
}

/* ---------- Reduced motion ---------- */

@media (prefers-reduced-motion: reduce) {
    .login-hero::before,
    .login-glow,
    .login-bloom,
    .login-beam,
    .login-motes {
        display: none;
    }

    .login-photo,
    .login-photo-wrap,
    .login-brand,
    .login-reveal,
    .login-char,
    .login-eye,
    .login-error,
    .login-content h1::after,
    .login-submit::after {
        animation: none;
    }

    .login-photo-wrap {
        transform: none;
        transition: none;
    }

    .login-field > span,
    .login-field > label,
    .login-field input,
    .login-submit,
    .ma-password-toggle {
        transition: none;
    }

    .login-field:focus-within > span,
    .login-field:focus-within > label {
        transform: none;
    }

    .login-submit:active:not(:disabled),
    .ma-password-toggle:hover,
    .ma-password-toggle:active { transform: none; }
}
</style>