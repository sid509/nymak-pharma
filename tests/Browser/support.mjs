import { chromium } from 'playwright';

/** Launch Chrome with the suite's standard tunnel/DNS escape hatches. */
export const launchBrowser = () => {
    const args = process.env.NYMAK_HOST_RESOLVER_RULES
        ? [`--host-resolver-rules=${process.env.NYMAK_HOST_RESOLVER_RULES}`]
        : [];

    return chromium.launch({
        channel: process.env.BROWSER_CHANNEL ?? 'chrome',
        headless: !process.env.HEADED,
        args,
    });
};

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
