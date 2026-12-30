import { beforeEach, describe, expect, it, vi } from 'vitest';
import { brochureDownloadProps, certificationViewProps, contactClickProps, conversionProps, trackAnalyticsEvent } from '../../resources/js/analytics';

describe('analytics conversion helpers', () => {
    beforeEach(() => {
        window.nymakTrack = vi.fn();
    });

    it('maps contact methods to the requested conversion event names', () => {
        expect(contactClickProps('phone', 'header')).toEqual({
            'data-nymak-event': 'click_phone',
            'data-nymak-params': '{"location":"header"}',
        });
        expect(contactClickProps('email', 'footer')['data-nymak-event']).toBe('click_email');
        expect(contactClickProps('whatsapp', 'floating')['data-nymak-event']).toBe('click_whatsapp');
    });

    it('uses the requested brochure and certification event names', () => {
        expect(brochureDownloadProps('contact_page', '/files/brochure.pdf')).toEqual({
            'data-nymak-event': 'download_brochure',
            'data-nymak-params': '{"location":"contact_page","file_path":"/files/brochure.pdf"}',
        });
        expect(certificationViewProps({ name: 'WHO-GMP', issuer: 'WHO' }, 'home_hero')).toEqual({
            'data-nymak-event': 'view_certification',
            'data-nymak-params': '{"certification_name":"WHO-GMP","issuer":"WHO","location":"home_hero"}',
        });
    });

    it('omits empty optional parameters and tolerates a missing tracker', () => {
        expect(conversionProps('custom_event', { location: 'test', issuer: undefined })).toEqual({
            'data-nymak-event': 'custom_event',
            'data-nymak-params': '{"location":"test"}',
        });

        trackAnalyticsEvent('custom_event', { location: 'test', issuer: undefined });
        expect(window.nymakTrack).toHaveBeenCalledWith('custom_event', { location: 'test' });

        delete window.nymakTrack;
        expect(() => trackAnalyticsEvent('custom_event', {})).not.toThrow();
    });
});
