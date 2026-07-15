<template>
    <Modal :show="show" @close="$emit('close')">
        <h2 class="modal-title">Add a comment</h2>
        <form class="comment-form" @submit.prevent="submit">
            <textarea
                v-model="body"
                class="comment-form__textarea"
                rows="4"
                placeholder="What's on your mind?"
                required
            ></textarea>
            <p v-if="error" class="comment-form__error">{{ error }}</p>
            <div class="comment-form__actions">
                <button type="button" class="btn btn--ghost" @click="$emit('close')">Cancel</button>
                <button type="submit" class="btn btn--primary" :disabled="submitting">
                    {{ submitting ? 'Posting…' : 'Post comment' }}
                </button>
            </div>
        </form>
    </Modal>
</template>

<script setup>
import { ref } from 'vue';
import Modal from './Modal.vue';

defineProps({
    show: { type: Boolean, required: true },
});
const emit = defineEmits(['close', 'created']);

const body = ref('');
const error = ref('');
const submitting = ref(false);

async function submit() {
    submitting.value = true;
    error.value = '';

    try {
        const response = await window.axios.post('/api/comments', { body: body.value });
        emit('created', response.data);
        body.value = '';
        emit('close');
    } catch (e) {
        error.value = e.response?.data?.message ?? 'Could not post comment.';
    } finally {
        submitting.value = false;
    }
}
</script>
