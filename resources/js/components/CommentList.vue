<template>
    <section class="comment-list">
        <div class="comment-list__header">
            <h2>Comments</h2>
            <button type="button" class="btn btn--primary" @click="showModal = true">Add comment</button>
        </div>

        <div class="comment-list__tabs">
            <button
                type="button"
                class="tab"
                :class="{ 'tab--active': filter === 'all' }"
                @click="filter = 'all'"
            >
                All
            </button>
            <button
                type="button"
                class="tab"
                :class="{ 'tab--active': filter === 'mine' }"
                @click="filter = 'mine'"
            >
                Mine
            </button>
        </div>

        <p v-if="loading">Loading comments…</p>
        <p v-else-if="visibleComments.length === 0" class="comment-list__empty">
            {{ filter === 'mine' ? "You haven't posted any comments yet." : 'No comments yet.' }}
        </p>
        <ul v-else class="comment-list__items">
            <CommentItem
                v-for="comment in visibleComments"
                :key="comment.id"
                :comment="comment"
                @delete="deleteComment"
                @like-toggled="refresh"
            />
        </ul>

        <AddCommentModal :show="showModal" @close="showModal = false" @created="refresh" />
    </section>
</template>

<script setup>
import { computed, onMounted, ref } from 'vue';
import AddCommentModal from './AddCommentModal.vue';
import CommentItem from './CommentItem.vue';

const emit = defineEmits(['changed']);

const comments = ref([]);
const loading = ref(true);
const showModal = ref(false);
const filter = ref('all');

const visibleComments = computed(() =>
    filter.value === 'mine' ? comments.value.filter((c) => c.is_own_comment) : comments.value
);

async function refresh() {
    const response = await window.axios.get('/api/comments');
    comments.value = response.data.data;
    emit('changed');
}

async function deleteComment(id) {
    await window.axios.delete(`/api/comments/${id}`);
    await refresh();
}

onMounted(async () => {
    loading.value = true;
    await refresh();
    loading.value = false;
});
</script>
