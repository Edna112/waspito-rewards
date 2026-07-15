import { reactive } from 'vue';

const STORAGE_KEY = 'waspi_auth';

const stored = JSON.parse(localStorage.getItem(STORAGE_KEY) ?? 'null');

export const auth = reactive({
    token: stored?.token ?? null,
    user: stored?.user ?? null,
});

export function setAuth(token, user) {
    auth.token = token;
    auth.user = user;
    localStorage.setItem(STORAGE_KEY, JSON.stringify({ token, user }));
    window.axios.defaults.headers.common.Authorization = `Bearer ${token}`;
}

export function clearAuth() {
    auth.token = null;
    auth.user = null;
    localStorage.removeItem(STORAGE_KEY);
    delete window.axios.defaults.headers.common.Authorization;
}

if (auth.token) {
    window.axios.defaults.headers.common.Authorization = `Bearer ${auth.token}`;
}
