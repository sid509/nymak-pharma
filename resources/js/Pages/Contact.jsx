import FontAwesomeIcon from '../Components/FontAwesomeIcon';
import { faBuilding } from '@fortawesome/free-solid-svg-icons/faBuilding';
import { faClock } from '@fortawesome/free-solid-svg-icons/faClock';
import { faDownload } from '@fortawesome/free-solid-svg-icons/faDownload';
import { faEnvelope } from '@fortawesome/free-solid-svg-icons/faEnvelope';
import { faLocationDot } from '@fortawesome/free-solid-svg-icons/faLocationDot';
import { faPhone } from '@fortawesome/free-solid-svg-icons/faPhone';
import { usePage } from '@inertiajs/react';

import EnquiryForm from '../Components/EnquiryForm';
import ResponsiveImage from '../Components/ResponsiveImage';
import { Container, PageHero, WhatsAppIcon } from '../Components/Ui';
import SiteLayout from '../Layouts/SiteLayout';
import { useT } from '../i18n/useT';
import { trackBrochureDownload, trackContactClick } from '../analytics';

export default function Contact({ seo, offices, products, selectedProduct, formStartedAt, honeypot, content }) {
    const { site, flash } = usePage().props;
    const { t } = useT();
    const officeName = (name) => name.replace(/^Nymak Pharma\b/, 'Nymak Pharma Pvt. Ltd.');
    const mapEmbedUrl = (office) => {
        if (!office.map_url || office.latitude == null || office.longitude == null) {
            return null;
        }
        const params = new URLSearchParams({ q: `${office.latitude},${office.longitude}`, z: '16', output: 'embed' });

        return `https://www.google.com/maps?${params.toString()}`;
    };

    return (
        <SiteLayout>
            <PageHero eyebrow={content.hero_eyebrow} breadcrumbs={[['Home', '/'], ['Contact Us']]}
                title={content.hero_title}
                lead={content.hero_lead} />

            <section className="py-14 sm:py-20">
                <Container className="grid gap-12 lg:grid-cols-[1fr_420px]">
                    {/* Form */}
                    <div>
                        {flash?.success && (
                            <div role="status" className="mb-6 rounded-xl border border-brand-200 bg-brand-50 p-4 text-sm font-semibold text-brand-900">
                                {flash.success}
                            </div>
                        )}
                        <div className="rounded-2xl border border-ink-100 bg-white p-6 shadow-card sm:p-8">
                            <h2 className="t-h3 text-ink-900">{content.form_title}</h2>
                            <p className="mt-1 text-sm text-ink-500">{content.form_lead}</p>
                            <div className="mt-6">
                                <EnquiryForm products={products} selectedProduct={selectedProduct} formStartedAt={formStartedAt} honeypot={honeypot} />
                            </div>
                        </div>
                    </div>

                    {/* Contact details - consistent NAP */}
                    <aside className="space-y-5 lg:sticky lg:top-28 lg:self-start">
                        <div className="rounded-2xl bg-ink-950 p-6 text-white">
                            <h2 className="t-h4">{t('Head Office & Works')}</h2>
                            <address className="mt-4 space-y-3 text-sm not-italic">
                                <p className="flex gap-2.5">
                                    <FontAwesomeIcon style={{ fontSize: 16 }} icon={faLocationDot} className="mt-0.5 shrink-0 text-brand-400" aria-hidden />
                                    <span className="text-ink-200">
                                        {site.address.street}, {site.address.city}, {site.address.region}, {site.address.postal_code}, {site.address.country}
                                    </span>
                                </p>
                                <p>
                                    <a href={`tel:${site.phone_href}`} onClick={() => trackContactClick('phone', 'contact_page')} className="flex gap-2.5 py-2 font-semibold transition-colors hover:text-white">
                                        <FontAwesomeIcon style={{ fontSize: 16 }} icon={faPhone} className="mt-0.5 shrink-0 text-brand-400" aria-hidden />{site.phone}
                                    </a>
                                </p>
                                <p>
                                    <a href={`mailto:${site.email}`} onClick={() => trackContactClick('email', 'contact_page')} className="flex gap-2.5 py-2 font-semibold transition-colors hover:text-white">
                                        <FontAwesomeIcon style={{ fontSize: 16 }} icon={faEnvelope} className="mt-0.5 shrink-0 text-brand-400" aria-hidden />{site.email}
                                    </a>
                                </p>
                                <p className="flex gap-2.5 text-ink-200">
                                    <FontAwesomeIcon style={{ fontSize: 16 }} icon={faClock} className="mt-0.5 shrink-0 text-brand-400" aria-hidden />
                                    <span>{t('Mon-Sat, 9:30-18:30 IST')}</span>
                                </p>
                            </address>
                            <div className="mt-5 flex flex-col gap-2.5 border-t border-ink-800 pt-5">
                                <a href={`https://wa.me/${site.whatsapp}`} target="_blank" rel="noopener noreferrer"
                                   onClick={() => trackContactClick('whatsapp', 'contact_page')}
                                   className="inline-flex items-center gap-2 py-1.5 text-sm font-semibold text-brand-300 transition-colors hover:text-white">
                                    <WhatsAppIcon size={16} /> {t('Chat on WhatsApp')}
                                </a>
                                <a href={`/${site.brochure}`} target="_blank" rel="noopener noreferrer"
                                   onClick={() => trackBrochureDownload('contact_page', `/${site.brochure}`)}
                                   className="inline-flex items-center gap-2 py-1.5 text-sm font-semibold text-brand-300 transition-colors hover:text-white">
                                    <FontAwesomeIcon style={{ fontSize: 16 }} icon={faDownload} aria-hidden /> {t('Download product brochure (PDF)')}
                                </a>
                            </div>
                        </div>

                        {offices.map((o) => {
                            const embedUrl = mapEmbedUrl(o);

                            return (
                                <address key={o.name} className="card-hover rounded-2xl border border-ink-100 bg-white p-5 not-italic shadow-card">
                                    <h3 className="flex items-center gap-2 text-sm font-semibold text-ink-900">
                                        <FontAwesomeIcon style={{ fontSize: 15 }} icon={faBuilding} className="text-brand-700" aria-hidden />{officeName(o.name)}
                                    </h3>
                                    {o.image && <ResponsiveImage src={o.image} alt={`${o.name} logo`} sizes="110px" className="mt-3 h-8 w-auto object-contain" loading="lazy" />}
                                    <p className="mt-2 text-sm leading-relaxed text-ink-600">{o.address}</p>
                                    {embedUrl && (
                                        <div className="mt-3 overflow-hidden rounded-xl border border-ink-200 bg-ink-50">
                                            <iframe src={embedUrl} title={`${officeName(o.name)} ${t('Map')}`}
                                                    className="h-44 w-full border-0" loading="lazy"
                                                    referrerPolicy="no-referrer-when-downgrade" allowFullScreen />
                                        </div>
                                    )}
                                    {o.map_url && (
                                        <a href={o.map_url} target="_blank" rel="noopener noreferrer"
                                           className="mt-2 inline-flex items-center gap-2 text-sm font-semibold text-brand-700 hover:underline">
                                            <FontAwesomeIcon style={{ fontSize: 13 }} icon={faLocationDot} aria-hidden />{t('Get directions')}
                                        </a>
                                    )}
                                    {(o.phone || o.phone_alt) && (
                                        <p className="mt-2 text-sm font-semibold text-ink-800">{[o.phone, o.phone_alt].filter(Boolean).join(' · ')}</p>
                                    )}
                                    {o.email && <a href={`mailto:${o.email}`} onClick={() => trackContactClick('email', 'contact_page')} className="mt-1 block py-1.5 text-sm font-semibold text-brand-700 hover:underline">{o.email}</a>}
                                </address>
                            );
                        })}
                    </aside>
                </Container>
            </section>
        </SiteLayout>
    );
}
