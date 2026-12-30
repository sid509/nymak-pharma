const cleanParams = (params) => Object.fromEntries(
    Object.entries(params).filter(([, value]) => value !== undefined && value !== null && value !== ''),
);

export function conversionProps(event, params = {}) {
    return {
        'data-nymak-event': event,
        'data-nymak-params': JSON.stringify(cleanParams(params)),
    };
}

export function trackAnalyticsEvent(event, params = {}) {
    if (typeof window !== 'undefined' && window.nymakTrack) {
        window.nymakTrack(event, cleanParams(params));
    }
}

export function contactClickProps(method, location) {
    const events = {
        phone: 'click_phone',
        email: 'click_email',
        whatsapp: 'click_whatsapp',
    };

    return events[method] ? conversionProps(events[method], { location }) : {};
}

export function brochureDownloadProps(location, filePath) {
    return conversionProps('download_brochure', { location, file_path: filePath });
}

export function certificationViewProps(certification, location) {
    return conversionProps('view_certification', {
        certification_name: certification?.name || certification?.label,
        issuer: certification?.issuer,
        location,
    });
}

export function trackCertificationView(certification, location) {
    trackAnalyticsEvent('view_certification', {
        certification_name: certification?.name || certification?.label,
        issuer: certification?.issuer,
        location,
    });
}
