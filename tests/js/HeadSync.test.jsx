import { usePage } from '@inertiajs/react';
import { render } from '@testing-library/react';
import { afterEach, describe, expect, it, vi } from 'vitest';
import HeadSync from '../../resources/js/Components/HeadSync';

const inertiaPage = (url) => ({
    props: {
        seo: {},
        locales: {},
        locale: 'en',
    },
    url,
});

describe('HeadSync', () => {
    afterEach(() => {
        delete window.nymakTrack;
    });

    it('tracks SPA page views even when the layout remounts', () => {
        window.nymakTrack = vi.fn();
        vi.mocked(usePage).mockReturnValue(inertiaPage('/'));

        const first = render(<HeadSync />);
        expect(window.nymakTrack).not.toHaveBeenCalled();

        vi.mocked(usePage).mockReturnValue(inertiaPage('/products'));
        first.rerender(<HeadSync />);
        expect(window.nymakTrack).toHaveBeenCalledWith('page_view', { page_path: '/products' });

        first.unmount();
        vi.mocked(usePage).mockReturnValue(inertiaPage('/contact'));
        render(<HeadSync />);
        expect(window.nymakTrack).toHaveBeenCalledWith('page_view', { page_path: '/contact' });
    });
});
