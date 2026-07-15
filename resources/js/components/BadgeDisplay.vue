<template>
    <div class="badge-display">
        <p class="badge-display__points">{{ points }} pts</p>
        <p class="badge-display__badge">
            <span v-if="currentBadge" class="badge-pill" :class="`badge-pill--${currentBadge}`">{{ currentBadge }}</span>
            <span v-else class="badge-pill badge-pill--none">no badge yet</span>
        </p>
        <p v-if="nextBadge" class="badge-display__next">Next: {{ nextBadge }}</p>
    </div>
</template>

<script setup>
import { onMounted, ref, watch } from 'vue';
import { GRADER_ACCESS_TOKEN } from '../constants';
import { auth } from '../state/auth';

const props = defineProps({
    refreshKey: { type: Number, default: 0 },
});

const points = ref(auth.user?.points ?? 0);
const currentBadge = ref(auth.user?.current_badge ?? null);
const nextBadge = ref(null);

async function refresh() {
    const response = await window.axios.get('/api/users', {
        params: { access_token: GRADER_ACCESS_TOKEN },
    });

    const me = response.data.data.find((user) => user.id === auth.user?.id);

    if (me) {
        points.value = me.points;
        currentBadge.value = me.current_badge;
        nextBadge.value = me.next_badge;
    }
}

onMounted(refresh);
watch(() => props.refreshKey, refresh);
</script>
