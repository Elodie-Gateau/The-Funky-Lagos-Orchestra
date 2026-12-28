import { useAuthStore } from "../stores/auth.js";

export function adminFetch(url, options = {}) {
    const auth = useAuthStore();
    return fetch(url, {
        ...options,
        credentials: "include",
        headers: {
            ...options.headers,
            "X-CSRF-Token": auth.user?.csrfToken ?? "",
        },
    });
}
