/** Shared browser-test page options. */
export const browserPageOptions = (options = {}) => ({
    ...options,
    ...(process.env.NYMAK_BASIC_AUTH_USER && process.env.NYMAK_BASIC_AUTH_PASSWORD
        ? {
            httpCredentials: {
                username: process.env.NYMAK_BASIC_AUTH_USER,
                password: process.env.NYMAK_BASIC_AUTH_PASSWORD,
            },
        }
        : {}),
});
