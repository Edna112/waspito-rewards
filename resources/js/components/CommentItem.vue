<template>
    <li class="comment-item">
        <div class="comment-item__body">
            <p class="comment-item__author">{{ comment.user.name }}</p>
            <p class="comment-item__text">{{ comment.body }}</p>
        </div>
        <div class="comment-item__actions">
            <button
                type="button"
                class="btn btn--like"
                :class="{ 'btn--like-active': comment.liked_by_current_user }"
                :disabled="liking"
                @click="toggleLike"
            >
                &hearts; {{ comment.likes_count }}
            </button>
            <button
                v-if="comment.is_own_comment"
                type="button"
                class="btn btn--ghost btn--small"
                :disabled="deleting"
                @click="$emit('delete', comment.id)"
            >
                Delete
            </button>
        </div>
    </li>
</template>

<script setup>
import { ref } from 'vue';

const props = defineProps({
    comment: { type: Object, required: true },
});
const emit = defineEmits(['delete', 'like-toggled']);

const liking = ref(false);
const deleting = ref(false);

async function toggleLike() {
    liking.value = true;

    try {
        if (props.comment.liked_by_current_user) {
            await window.axios.delete(`/api/comments/${props.comment.id}/like`);
        } else {
            await window.axios.post(`/api/comments/${props.comment.id}/like`);
        }
        emit('like-toggled', props.comment.id);
    } finally {
        liking.value = false;
    }
}
</script>
