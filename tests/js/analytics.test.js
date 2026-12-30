import { beforeEach, describe, expect, it, vi } from 'vitest';
import { trackAnalyticsEvent, trackBrochureDownload, trackCertificationView, trackContactClick } from '../../resources/js/analytics';

describe('analytics conversion helpers', () => {
    beforeEach(() => {
        window.nymakTrack = vi.fn();
    });

    it('maps contact methods to the requested conversion event names', () => {
        trackContactClick('phone', 'header');
        trackContactClick('email', 'footer');
        trackContactClick('whatsapp', 'floating');

        expect(window.nymakTrack).toHaveBeenNthCalledWith(1, 'click_phone', { location: 'header' });
        expect(window.nymakTrack).toHaveBeenNthCalledWith(2, 'click_email', { location: 'footer' });
        expect(window.nymakTrack).toHaveBeenNthCalledWith(3, 'click_whatsapp', { location: 'floating' });
    });

    it('uses the requested brochure and certification event names', () => {
        trackBrochureDownload('contact_page', '/files/brochure.pdf');
        trackCertificationView({ name: 'WHO-GMP', issuer: 'WHO' }, 'home_hero');

        expect(window.nymakTrack).toHaveBeenNthCalledWith(1, 'download_brochure', {
            location: 'contact_page',
            file_path: '/files/brochure.pdf',
        });
        expect(window.nymakTrack).toHaveBeenNthCalledWith(2, 'view_certification', {
            certification_name: 'WHO-GMP',
            issuer: 'WHO',
            location: 'home_hero',
        });
    });

    it('omits empty optional parameters and tolerates a missing tracker', () => {
        trackAnalyticsEvent('custom_event', { location: 'test', issuer: undefined });
        expect(window.nymakTrack).toHaveBeenCalledWith('custom_event', { location: 'test' });

        delete window.nymakTrack;
        expect(() => trackContactClick('phone', 'header')).not.toThrow();
    });
});
