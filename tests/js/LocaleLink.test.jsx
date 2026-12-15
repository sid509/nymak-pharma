import { describe, expect, it } from 'vitest';
import { localizedHref } from '../../resources/js/i18n/LocaleLink';

describe('localizedHref', () => {
    it('prefixes internal paths in a non-English locale', () => {
        expect(localizedHref('/products', 'fr')).toBe('/fr/products');
        expect(localizedHref('/about', 'es')).toBe('/es/about');
    });

    it('does not double-prefix an already localized path', () => {
        expect(localizedHref('/fr/product/iv-fluids', 'fr')).toBe('/fr/product/iv-fluids');
        expect(localizedHref('/es/products', 'es')).toBe('/es/products');
        expect(localizedHref('/fr', 'fr')).toBe('/fr');
    });

    it('does not mistake a same-prefix word for the locale prefix', () => {
        expect(localizedHref('/francais', 'fr')).toBe('/fr/francais');
    });

    it('leaves English, external and non-string hrefs unchanged', () => {
        expect(localizedHref('/products', 'en')).toBe('/products');
        expect(localizedHref('https://example.com/products', 'fr')).toBe('https://example.com/products');
        expect(localizedHref(null, 'fr')).toBeNull();
    });
});
