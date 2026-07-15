<template>
    <Teleport to="body">
        <div v-if="show" class="modal-overlay" @click.self="$emit('close')">
            <div class="modal-panel" role="dialog" aria-modal="true">
                <button type="button" class="modal-close" @click="$emit('close')" aria-label="Close">&times;</button>
                <slot />
            </div>
        </div>
    </Teleport>
</template>

<script setup>
defineProps({
    show: { type: Boolean, required: true },
});
defineEmits(['close']);
</script>
