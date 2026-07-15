<template>
    <div class="login-form">
        <h1 class="brand-title">WASPI Rewards</h1>
        <p class="login-form__hint">
            {{ mode === 'login'
                ? "Enter a seeded user's email to continue (e.g. betty@waspi.test)."
                : 'Create a new account with just your name and email.' }}
        </p>
        <form @submit.prevent="submit">
            <input
                v-if="mode === 'register'"
                v-model="name"
                type="text"
                placeholder="Your name"
                required
                class="login-form__input"
            />
            <input v-model="email" type="email" placeholder="you@example.com" required class="login-form__input" />
            <button type="submit" class="btn btn--primary" :disabled="submitting">
                {{ submitting ? 'Please wait…' : (mode === 'login' ? 'Continue' : 'Create account') }}
            </button>
        </form>
        <p v-if="error" class="login-form__error">{{ error }}</p>
        <button type="button" class="login-form__toggle" @click="toggleMode">
            {{ mode === 'login' ? 'New here? Create an account' : 'Already have an account? Log in' }}
        </button>
    </div>
</template>

<script setup>
import { ref } from 'vue';
import { setAuth } from '../state/auth';

const mode = ref('login');
const name = ref('');
const email = ref('');
const error = ref('');
const submitting = ref(false);

function toggleMode() {
    mode.value = mode.value === 'login' ? 'register' : 'login';
    error.value = '';
}

async function submit() {
    submitting.value = true;
    error.value = '';

    try {
        const response = mode.value === 'login'
            ? await window.axios.post('/api/login', { email: email.value })
            : await window.axios.post('/api/register', { name: name.value, email: email.value });

        setAuth(response.data.token, response.data.user);
    } catch (e) {
        if (e.response?.status === 422) {
            const errors = e.response.data.errors ?? {};
            error.value = Object.values(errors).flat()[0]
                ?? (mode.value === 'login' ? 'No user found with that email.' : 'Could not create that account.');
        } else {
            error.value = 'Something went wrong, please try again.';
        }
    } finally {
        submitting.value = false;
    }
}
</script>
