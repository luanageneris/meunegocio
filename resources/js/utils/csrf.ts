const csrfErrorMessage =
    'Não foi possível renovar sua sessão. Recarregue a página e tente novamente.';
const sessionExpiredMessage = 'Sua sessão expirou. Entre novamente para continuar.';

export async function refreshCsrfToken(): Promise<string> {
    let response: Response;

    try {
        response = await fetch('/auth/csrf-token', {
            credentials: 'include',
            headers: {
                Accept: 'application/json',
                'Cache-Control': 'no-cache',
            },
        });
    } catch (error) {
        console.error('Falha ao renovar o token de segurança:', error);
        throw new Error(csrfErrorMessage);
    }

    if (response.status === 401) {
        throw new Error(sessionExpiredMessage);
    }

    if (!response.ok) {
        throw new Error(csrfErrorMessage);
    }

    let payload: { data?: { token?: string } } | null;
    try {
        payload = await response.json();
    } catch (error) {
        console.error('Resposta inválida ao renovar o token de segurança:', error);
        throw new Error(csrfErrorMessage);
    }

    const token = payload?.data?.token;
    if (!token || typeof token !== 'string') {
        throw new Error(csrfErrorMessage);
    }

    document
        .querySelector('meta[name="csrf-token"]')
        ?.setAttribute('content', token);

    return token;
}

export async function fetchWithCsrf(
    url: string,
    options: RequestInit,
): Promise<Response> {
    const headers = new Headers(options.headers);
    const token = document
        .querySelector('meta[name="csrf-token"]')
        ?.getAttribute('content');

    if (token) {
        headers.set('X-CSRF-TOKEN', token);
    }

    let response = await fetch(url, { ...options, headers });

    if (response.status === 419) {
        headers.set('X-CSRF-TOKEN', await refreshCsrfToken());
        response = await fetch(url, { ...options, headers });
    }

    if (response.status === 419) {
        throw new Error(csrfErrorMessage);
    }

    if (response.status === 401) {
        throw new Error(sessionExpiredMessage);
    }

    return response;
}
