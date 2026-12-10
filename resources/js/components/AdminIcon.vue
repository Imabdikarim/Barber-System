<script setup>
defineProps({
    name: { type: String, required: true },
    size: { type: Number, default: 20 },
});

const paths = {
    overview: 'M3 3h7v7H3z M14 3h7v7h-7z M3 14h7v7H3z M14 14h7v7h-7z',
    shop: 'M3 9l2-5h14l2 5v2a2 2 0 0 1-4 0 2 2 0 0 1-5 0 2 2 0 0 1-5 0 2 2 0 0 1-4 0z M5 14v6h14v-6 M10 20v-5h4v5',
    users: 'M15 7a3 3 0 1 1-6 0 3 3 0 0 1 6 0z M6 20v-2a4 4 0 0 1 4-4h4a4 4 0 0 1 4 4v2 M5 5a3 3 0 0 0 0 6 M19 5a3 3 0 0 1 0 6 M2 19v-1a4 4 0 0 1 2-3.5 M22 19v-1a4 4 0 0 0-2-3.5',
    calendar: 'M5 5h14a2 2 0 0 1 2 2v12a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V7a2 2 0 0 1 2-2z M7 3v4 M17 3v4 M3 10h18 M8 15h2 M14 15h2',
    payments: 'M5 5h14a2 2 0 0 1 2 2v10a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V7a2 2 0 0 1 2-2z M3 10h18 M7 15h4',
    moon: 'M20.9 13.4a9 9 0 1 1-10.3-10.3 7 7 0 0 0 10.3 10.3z',
    sun: 'M16 12a4 4 0 1 1-8 0 4 4 0 0 1 8 0z M12 2v2 M12 20v2 M2 12h2 M20 12h2 M5 5l1.5 1.5 M17.5 17.5 19 19 M5 19l1.5-1.5 M17.5 6.5 19 5',
    logout: 'M10 17l5-5-5-5 M7 12h8 M14 4h5a2 2 0 0 1 2 2v12a2 2 0 0 1-2 2h-5',
    arrow: 'M4 12h15 M13 6l6 6-6 6',
    menu: 'M4 6h16 M4 12h16 M4 18h16',
    close: 'M6 6l12 12 M18 6L6 18',
    eye: 'M2 12s3.6-6 10-6 10 6 10 6-3.6 6-10 6-10-6-10-6z M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0z',
    eyeOff: 'M3 3l18 18 M10.6 6.1A11 11 0 0 1 12 6c6.4 0 10 6 10 6a17 17 0 0 1-2.6 3.1 M6.3 7.8A16 16 0 0 0 2 12s3.6 6 10 6c1.5 0 2.8-.3 4-.8',
    lock: 'M6 11h12a2 2 0 0 1 2 2v6a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2v-6a2 2 0 0 1 2-2z M8 11V7a4 4 0 1 1 8 0v4',
};
</script>

<template>
    <svg :width="size" :height="size" viewBox="0 0 24 24" fill="none" stroke="currentColor"
         stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
        <path :d="paths[name]" />
    </svg>
</template>
