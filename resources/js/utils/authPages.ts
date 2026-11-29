const PUBLIC_AUTH_PATHS = [
    '/',
    '/login',
    '/registre-se',
    '/register',
    '/forgot-password',
    '/reset-password',
    '/two-factor-challenge',
    '/oauth/callback',
    '/auth/google',
    '/politica-de-privacidade',
];

export const isPublicAuthPage = (pathname: string = window.location.pathname): boolean =>
    PUBLIC_AUTH_PATHS.some((path) => pathname === path || pathname.startsWith(`${path}/`));
