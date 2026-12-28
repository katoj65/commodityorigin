import axios from 'axios';

let activeInstallations = 0;
let responseInterceptorId = null;

function isChatSubmission(config) {
    if (config?.method?.toLowerCase() !== 'post' || !config.url) return false;

    try {
        return new URL(config.url, window.location.origin).pathname === new URL(route('chat.store'), window.location.origin).pathname;
    } catch {
        return false;
    }
}

function responseErrors(payload) {
    return payload?.props?.errors ?? payload?.errors ?? null;
}

export function startChatResponseDebugLogging() {
    activeInstallations += 1;

    if (activeInstallations === 1) {
        responseInterceptorId = axios.interceptors.response.use((response) => {
            if (isChatSubmission(response.config)) {
                console.log('[AI chat] /chat/ response', {
                    status: response.status,
                    payload: response.data,
                });

                const errors = responseErrors(response.data);
                if (errors && Object.keys(errors).length > 0) {
                    console.error('[AI chat] /chat/ returned validation errors', {
                        status: response.status,
                        payload: errors,
                    });
                }
            }

            return response;
        }, (error) => {
            if (isChatSubmission(error?.config)) {
                console.error('[AI chat] /chat/ request failed', {
                    status: error.response?.status ?? null,
                    payload: error.response?.data ?? null,
                    message: error.response ? undefined : error.message,
                });
            }

            return Promise.reject(error);
        });

    }

    return () => {
        activeInstallations = Math.max(0, activeInstallations - 1);
        if (activeInstallations === 0 && responseInterceptorId !== null) {
            axios.interceptors.response.eject(responseInterceptorId);
            responseInterceptorId = null;
        }
    };
}
