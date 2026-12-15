import { Link, usePage } from '@inertiajs/react';

/**
 * Inertia <Link> that prefixes internal hrefs with the current locale
 * (/fr/about, /es/products). External URLs and English pass through unchanged.
 * Use it anywhere on the public site in place of <Link>.
 */
export function localizedHref(href, locale = 'en') {
    if (locale === 'en' || typeof href !== 'string' || !href.startsWith('/')) {
        return href;
    }

    if (href === `/${locale}` || href.startsWith(`/${locale}/`)) {
        return href;
    }

    return `/${locale}${href}`;
}

export default function LocaleLink({ href, ...props }) {
    const { locale = 'en' } = usePage().props;

    return <Link href={localizedHref(href, locale)} {...props} />;
}
