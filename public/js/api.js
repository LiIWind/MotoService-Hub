export class ApiError extends Error {
    constructor(status, message, errors = {}) {
        super(message);
        this.status = status;
        this.errors = errors;
    }
}

async function readResponse(response) {
    const { status } = response;
    if (status === 204) return { status, data: null };

    const invalid = new ApiError(status, 'Nieprawidłowa odpowiedź serwera.');
    const mime = response.headers.get('Content-Type')?.split(';')[0].trim().toLowerCase();
    if (mime !== 'application/json') throw invalid;

    let payload;
    try {
        payload = await response.json();
    } catch (error) {
        if (error instanceof SyntaxError) throw invalid;
        throw error;
    }
    if (!payload || typeof payload !== 'object') throw invalid;
    if (!response.ok) {
        const { message, errors } = payload;
        if (typeof message !== 'string' || !errors || typeof errors !== 'object' || Array.isArray(errors)) {
            throw invalid;
        }
        throw new ApiError(status, message, errors);
    }
    if (!Object.hasOwn(payload, 'data')) throw invalid;
    return { status, data: payload.data };
}

export async function requestJson(path, { method = 'GET', body, csrfToken, signal } = {}) {
    if (typeof path !== 'string' || !path.startsWith('/api/')
        || !new URL(path, 'https://localhost').pathname.startsWith('/api/')) {
        throw new TypeError('Wymagana lokalna ścieżka API.');
    }
    const headers = { Accept: 'application/json' };
    if (body !== undefined) headers['Content-Type'] = 'application/json';
    if (['POST', 'PATCH', 'DELETE'].includes(method)) {
        if (!csrfToken) throw new ApiError(403, 'Otwórz formularz ponownie.');
        headers['X-CSRF-Token'] = csrfToken;
    }

    const timeout = new AbortController();
    const timer = setTimeout(() => timeout.abort(), 15000);
    try {
        const response = await fetch(path, {
            method, headers, credentials: 'same-origin', redirect: 'error',
            signal: signal ? AbortSignal.any([signal, timeout.signal]) : timeout.signal,
            body: JSON.stringify(body),
        });
        return await readResponse(response);
    } catch (error) {
        if (timeout.signal.aborted) throw new ApiError(0, 'Serwer nie odpowiedział na czas.');
        if (error.name === 'AbortError' || error instanceof ApiError) throw error;
        throw new ApiError(0, 'Nie udało się połączyć z serwerem.');
    } finally {
        clearTimeout(timer);
    }
}
