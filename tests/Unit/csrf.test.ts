import { strict as assert } from 'node:assert';
import { mock, test } from 'node:test';
import { fetchWithCsrf } from '../../resources/js/utils/csrf.ts';

function installTokenMeta(initialToken: string) {
    const originalDocument = Object.getOwnPropertyDescriptor(globalThis, 'document');
    let token = initialToken;
    const meta = {
        getAttribute: () => token,
        setAttribute: (_name: string, value: string) => {
            token = value;
        },
    };

    Object.defineProperty(globalThis, 'document', {
        configurable: true,
        value: { querySelector: () => meta },
    });

    return {
        getToken: () => token,
        restore: () => {
            if (originalDocument) {
                Object.defineProperty(globalThis, 'document', originalDocument);
            } else {
                Reflect.deleteProperty(globalThis, 'document');
            }
        },
    };
}

test('renews an expired token and retries the rejected request once', async () => {
    const meta = installTokenMeta('old-token');
    const calls: { url: string; token: string | null; body: BodyInit | null | undefined }[] = [];
    const fetchMock = mock.method(globalThis, 'fetch', async (input, init) => {
        const url = String(input);
        calls.push({ url, token: new Headers(init?.headers).get('X-CSRF-TOKEN'), body: init?.body });

        if (url === '/auth/csrf-token') {
            return Response.json({ data: { token: 'new-token' } });
        }

        return new Response(null, { status: calls.length === 1 ? 419 : 201 });
    });

    try {
        const response = await fetchWithCsrf('/api/admin/users', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: '{"name":"Maria"}',
        });

        assert.equal(response.status, 201);
        assert.deepEqual(calls.map((call) => call.url), [
            '/api/admin/users',
            '/auth/csrf-token',
            '/api/admin/users',
        ]);
        assert.equal(calls[0].token, 'old-token');
        assert.equal(calls[2].token, 'new-token');
        assert.equal(calls[2].body, calls[0].body);
        assert.equal(meta.getToken(), 'new-token');
    } finally {
        fetchMock.mock.restore();
        meta.restore();
    }
});

test('reports repeated token failures in Portuguese without another retry', async () => {
    const meta = installTokenMeta('old-token');
    const fetchMock = mock.method(globalThis, 'fetch', async (input) =>
        String(input) === '/auth/csrf-token'
            ? Response.json({ data: { token: 'new-token' } })
            : new Response(null, { status: 419 }),
    );

    try {
        await assert.rejects(
            fetchWithCsrf('/api/admin/users', { method: 'POST' }),
            /Não foi possível renovar sua sessão/,
        );
        assert.equal(fetchMock.mock.callCount(), 3);
    } finally {
        fetchMock.mock.restore();
        meta.restore();
    }
});

test('reports an expired authentication session without exposing server errors', async () => {
    const meta = installTokenMeta('old-token');
    let requests = 0;
    const fetchMock = mock.method(globalThis, 'fetch', async (input) =>
        String(input) === '/auth/csrf-token'
            ? Response.json({ data: { token: 'new-token' } })
            : new Response(null, { status: ++requests === 1 ? 419 : 401 }),
    );

    try {
        await assert.rejects(
            fetchWithCsrf('/api/admin/users', { method: 'POST' }),
            /Sua sessão expirou\. Entre novamente/,
        );
        assert.equal(fetchMock.mock.callCount(), 3);
    } finally {
        fetchMock.mock.restore();
        meta.restore();
    }
});

test('does not retry the action when token renewal fails', async () => {
    const meta = installTokenMeta('old-token');
    const fetchMock = mock.method(globalThis, 'fetch', async (input) =>
        String(input) === '/auth/csrf-token'
            ? new Response(null, { status: 401 })
            : new Response(null, { status: 419 }),
    );

    try {
        await assert.rejects(
            fetchWithCsrf('/api/admin/users', { method: 'POST' }),
            /Sua sessão expirou\. Entre novamente/,
        );
        assert.equal(fetchMock.mock.callCount(), 2);
    } finally {
        fetchMock.mock.restore();
        meta.restore();
    }
});
