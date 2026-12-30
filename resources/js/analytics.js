const cleanParams = (params) => Object.fromEntries(
    Object.entries(params).filter(([, value]) => value !== undefined && value !== null && value !== ''),
);

export function trackAnalyticsEvent(event, params = {}) {
    if (typeof window !== 'undefined' && window.nymakTrack) {
        window.nymakTrack(event, cleanParams(params));
    }
}

export function trackContactClick(method, location) {
    const events = {
        phone: 'click_phone',
        email: 'click_email',
        whatsapp: 'click_whatsapp',
    };
    if (events[method]) {
        trackAnalyticsEvent(events[method], { location });
    }
}

export function trackBrochureDownload(location, filePath) {
    trackAnalyticsEvent('download_brochure', { location, file_path: filePath });
}

export function trackCertificationView(certification, location) {
    trackAnalyticsEvent('view_certification', {
        certification_name: certification?.name || certification?.label,
        issuer: certification?.issuer,
        location,
    });
}
