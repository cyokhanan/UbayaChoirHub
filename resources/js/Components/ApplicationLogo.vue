<script setup>
// Logo UbayaChoirHub: huruf "U" yang dibentuk dari empat garis suara (SATB).
// Dua garis luar = Sopran & Bass, dua garis dalam = Alto & Tenor.
const gid = `uch-${Math.random().toString(36).slice(2, 9)}`;
</script>

<template>
    <svg viewBox="0 0 64 64" xmlns="http://www.w3.org/2000/svg" role="img" aria-label="Logo UbayaChoirHub">
        <defs>
            <linearGradient :id="gid" x1="0" y1="0" x2="1" y2="1">
                <stop offset="0" stop-color="#a78bfa" />
                <stop offset="1" stop-color="#6d28d9" />
            </linearGradient>
        </defs>
        <rect x="2" y="2" width="60" height="60" rx="16" :fill="`url(#${gid})`" />
        <path d="M16 18 V36 a16 16 0 0 0 32 0 V18" fill="none" stroke="#fff" stroke-width="6" stroke-linecap="round" />
        <rect x="25.5" y="24" width="4.5" height="16" rx="2.25" fill="#fff" fill-opacity=".85" />
        <rect x="34" y="20" width="4.5" height="20" rx="2.25" fill="#fff" fill-opacity=".85" />
    </svg>
</template>
