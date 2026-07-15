<template>
    <div class="app">
        <LoginForm v-if="!auth.token" />
        <div v-else class="app__main">
            <header class="app__header">
                <div>
                    <h1 class="brand-title">WASPI Rewards</h1>
                    <p class="app__user">Signed in as {{ auth.user.name }}</p>
                </div>
                <button type="button" class="btn btn--ghost" @click="logout">Log out</button>
            </header>

            <BadgeDisplay :refresh-key="refreshKey" />
            <CommentList @changed="refreshKey++" />
        </div>
    </div>
</template>

<script setup>
import { ref } from 'vue';
import BadgeDisplay from './BadgeDisplay.vue';
import CommentList from './CommentList.vue';
import LoginForm from './LoginForm.vue';
import { auth, clearAuth } from '../state/auth';

const refreshKey = ref(0);

async function logout() {
    try {
        await window.axios.post('/api/logout');
    } finally {
        clearAuth();
    }
}
</script>
