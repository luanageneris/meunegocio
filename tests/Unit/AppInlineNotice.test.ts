import vue from '@vitejs/plugin-vue';
import assert from 'node:assert/strict';
import { after, before, test } from 'node:test';
import { createServer, type ViteDevServer } from 'vite';
import { createSSRApp, h, type Component } from 'vue';
import { renderToString } from 'vue/server-renderer';

let server: ViteDevServer | undefined;
let AppInlineNotice: Component;

before(async () => {
    server = await createServer({
        configFile: false,
        plugins: [vue()],
        optimizeDeps: { noDiscovery: true },
        server: { middlewareMode: true, hmr: false },
        appType: 'custom',
    });
    ({ default: AppInlineNotice } = await server.ssrLoadModule(
        '/resources/js/components/AppInlineNotice.vue',
    ));
});

after(() => server?.close());

test('success announces the message and includes customizable recovery details', async () => {
    const html = await renderToString(
        createSSRApp({
            render: () =>
                h(
                    AppInlineNotice,
                    {
                        title: 'Solicitação recebida',
                        message: 'Confira seu e-mail.',
                    },
                    () => h('span', 'recovery@example.test'),
                ),
        }),
    );

    assert.match(html, /role="status"/);
    assert.match(html, /aria-atomic="true"/);
    assert.match(html, /Solicitação recebida/);
    assert.match(html, /Confira seu e-mail\./);
    assert.match(html, /<span>recovery@example\.test<\/span>/);
    assert.match(html, /aria-label="Fechar mensagem"/);
});

test('errors announce an alert without an unusable dismissal control', async () => {
    const html = await renderToString(
        createSSRApp({
            render: () =>
                h(AppInlineNotice, {
                    variant: 'error',
                    message: 'Tente novamente mais tarde.',
                    dismissible: false,
                }),
        }),
    );

    assert.match(html, /role="alert"/);
    assert.match(html, /Tente novamente mais tarde\./);
    assert.doesNotMatch(html, /Fechar mensagem/);
});
