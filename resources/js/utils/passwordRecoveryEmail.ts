const recoveryStorageKey = 'draft:auth.password-recovery.email';
const loginStorageKey = 'draft:auth.login.email';

function storeEmail(storageKey: string, email: string): void {
    window.sessionStorage.removeItem(storageKey);

    const trimmedEmail = email.trim();
    if (trimmedEmail) {
        window.sessionStorage.setItem(storageKey, trimmedEmail);
    }
}

function consumeEmail(storageKey: string): string {
    const email = window.sessionStorage.getItem(storageKey) ?? '';
    window.sessionStorage.removeItem(storageKey);

    return email;
}

export function storePasswordRecoveryEmail(email: string): void {
    storeEmail(recoveryStorageKey, email);
}

export function consumePasswordRecoveryEmail(): string {
    return consumeEmail(recoveryStorageKey);
}

export function storeLoginEmail(email: string): void {
    storeEmail(loginStorageKey, email);
}

export function consumeLoginEmail(): string {
    return consumeEmail(loginStorageKey);
}
