import { strict as assert } from 'node:assert';
import { test } from 'node:test';
import {
    consumeLoginEmail,
    consumePasswordRecoveryEmail,
    storeLoginEmail,
    storePasswordRecoveryEmail,
} from '../../resources/js/utils/passwordRecoveryEmail.ts';

function withSessionStorage(run: (values: Map<string, string>) => void): void {
    const previousWindow = Object.getOwnPropertyDescriptor(
        globalThis,
        'window',
    );
    const values = new Map<string, string>();
    const sessionStorage: Pick<Storage, 'getItem' | 'setItem' | 'removeItem'> =
        {
            getItem: (key) => values.get(key) ?? null,
            setItem: (key, value) => {
                values.set(key, value);
            },
            removeItem: (key) => {
                values.delete(key);
            },
        };

    Object.defineProperty(globalThis, 'window', {
        configurable: true,
        value: { sessionStorage },
    });

    try {
        run(values);
    } finally {
        if (previousWindow) {
            Object.defineProperty(globalThis, 'window', previousWindow);
        } else {
            Reflect.deleteProperty(globalThis, 'window');
        }
    }
}

test('transfers the trimmed email once and clears the browser draft', () => {
    withSessionStorage((values) => {
        storePasswordRecoveryEmail('  person+finance@example.test  ');

        assert.equal(
            consumePasswordRecoveryEmail(),
            'person+finance@example.test',
        );
        assert.equal(values.size, 0);
        assert.equal(consumePasswordRecoveryEmail(), '');
    });
});

test('an empty login email clears any previous recovery draft', () => {
    withSessionStorage(() => {
        storePasswordRecoveryEmail('previous@example.test');
        storePasswordRecoveryEmail('   ');

        assert.equal(consumePasswordRecoveryEmail(), '');
    });
});

test('keeps recovery and login transfers separate and returns the last submitted email once', () => {
    withSessionStorage((values) => {
        storePasswordRecoveryEmail('original@example.test');
        storeLoginEmail('  updated+recovery@example.test  ');

        assert.equal(consumePasswordRecoveryEmail(), 'original@example.test');
        assert.equal(consumeLoginEmail(), 'updated+recovery@example.test');
        assert.equal(consumeLoginEmail(), '');
        assert.equal(values.size, 0);
    });
});

test('an empty return email removes an earlier login transfer', () => {
    withSessionStorage(() => {
        storeLoginEmail('previous@example.test');
        storeLoginEmail('   ');

        assert.equal(consumeLoginEmail(), '');
    });
});

test('storage failures propagate so the UI can report them', () => {
    withSessionStorage(() => {
        storePasswordRecoveryEmail('previous@example.test');
        window.sessionStorage.setItem = () => {
            throw new Error('Storage blocked');
        };

        assert.throws(
            () => storePasswordRecoveryEmail('person@example.test'),
            /Storage blocked/,
        );
        assert.equal(consumePasswordRecoveryEmail(), '');

        window.sessionStorage.getItem = () => {
            throw new Error('Storage blocked');
        };

        assert.throws(() => consumePasswordRecoveryEmail(), /Storage blocked/);
    });
});
