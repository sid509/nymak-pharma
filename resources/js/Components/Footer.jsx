import FontAwesomeIcon from './FontAwesomeIcon';
import { faArrowUpRightFromSquare } from '@fortawesome/free-solid-svg-icons/faArrowUpRightFromSquare';
import { faEnvelope } from '@fortawesome/free-solid-svg-icons/faEnvelope';
import { faLocationDot } from '@fortawesome/free-solid-svg-icons/faLocationDot';
import { faPhone } from '@fortawesome/free-solid-svg-icons/faPhone';
import { usePage } from '@inertiajs/react';
import Link from '../i18n/LocaleLink';

import Logo from './Logo';
import SocialIcon from './SocialIcons';
import { useT } from '../i18n/useT';

function track(contact) {
    if (typeof window !== 'undefined' && window.nymakTrack) {
        window.nymakTrack('contact_click', { method: contact, location: 'footer' });
    }
}

export default function Footer() {
    const { site = {}, nav } = usePage().props;
    const { t } = useT();
    const year = new Date().getFullYear();
    const corporateOffice = (site.offices || []).find((office) => office.name?.toLowerCase().includes('corporate office'));

    return (
        <footer className="bg-ink-950 text-ink-200">
            <div className="mx-auto max-w-[90rem] px-4 py-14 sm:px-6 lg:px-10">
                <div className="grid gap-10 md:grid-cols-2 lg:grid-cols-4">
                    {/* Brand + NAP */}
                    <div>
                        <Link href="/"><Logo light />{' '}<span className="sr-only">{t('Home')}</span></Link>
                        <p className="mt-4 text-sm leading-relaxed text-ink-300">
                            {t('25+ years of efficacy-driven lifecare. WHO-GMP certified pharmaceutical manufacturer and exporter serving 24+ countries.')}
                        </p>
                        <div className="mt-4 flex gap-2">
                            {Object.entries(site.socials || {}).map(([key, href]) => (
                                <a key={key} href={href} target="_blank" rel="noopener noreferrer"
                                   aria-label={`Nymak Pharma on ${key}`}
                                   className="inline-flex h-11 w-11 items-center justify-center rounded-lg bg-ink-800 text-ink-200 transition-colors hover:bg-brand-700 hover:text-white">
                                    <SocialIcon name={key} size={16} />
                                </a>
                            ))}
                        </div>
                    </div>

                    {/* Quick links */}
                    <nav aria-label="Footer">
                        <p className="t-eyebrow text-gold-400">{t('Company')}</p>
                        <ul className="mt-4 text-sm">
                            {[
                                ['About Us', '/about'],
                                ['Manufacturing', '/manufacturing'],
                                ['Ahmedabad Office', '/ahmedabad'],
                                ['Quality & Certifications', '/quality-certifications'],
                                ['Global Presence', '/global-presence'],
                                ['Blog & Resources', '/blog'],
                                ['FAQs', '/faqs'],
                                ['Contact Us', '/contact'],
                            ].map(([name, href]) => (
                                <li key={href}><Link href={href} className="block py-2 transition-colors hover:text-white">{t(name)}</Link></li>
                            ))}
                        </ul>
                    </nav>

                    {/* Products */}
                    <nav aria-label="Product categories">
                        <p className="t-eyebrow text-gold-400">{t('Products')}</p>
                        <ul className="mt-4 text-sm">
                            <li><Link href="/products" className="block py-2 transition-colors hover:text-white">{t('All Products')}</Link></li>
                            {(nav?.categories || []).map((c) => (
                                <li key={c.href}><Link href={c.href} className="block py-2 transition-colors hover:text-white">{c.name}</Link></li>
                            ))}
                        </ul>
                    </nav>

                    {/* Contact / NAP - consistent name+address+phone (requirement #17) */}
                    <div>
                        <p className="t-eyebrow text-gold-400">{t('Get in Touch')}</p>
                        <address className="mt-4 space-y-3 text-sm not-italic">
                            <p className="flex gap-2">
                                <FontAwesomeIcon style={{ fontSize: 16 }} icon={faLocationDot} className="mt-0.5 shrink-0 text-gold-400" aria-hidden />
                                <span>
                                    <span className="block font-semibold text-ink-100">{t('Head Office & Works')}</span>
                                    {site.address.street}, {site.address.city}, {site.address.region}, {site.address.country}
                                </span>
                            </p>
                            {corporateOffice?.address && (
                                <p className="flex gap-2">
                                    <FontAwesomeIcon style={{ fontSize: 16 }} icon={faLocationDot} className="mt-0.5 shrink-0 text-gold-400" aria-hidden />
                                    <span>
                                        <span className="block font-semibold text-ink-100">{t('Corporate Office')}</span>
                                        {corporateOffice.map_url ? (
                                            <a href={corporateOffice.map_url} target="_blank" rel="noopener noreferrer"
                                               className="group inline-block transition-colors hover:text-white">
                                                {corporateOffice.address}
                                                <span className="mt-1 flex items-center gap-1.5 text-xs font-semibold text-gold-300 transition-colors group-hover:text-gold-200">
                                                    <FontAwesomeIcon style={{ fontSize: 11 }} icon={faArrowUpRightFromSquare} aria-hidden />{t('Get directions')}
                                                </span>
                                            </a>
                                        ) : corporateOffice.address}
                                    </span>
                                </p>
                            )}
                            <p>
                                <a href={`tel:${site.phone_href}`} onClick={() => track('phone')}
                                   className="flex gap-2 py-1.5 transition-colors hover:text-white">
                                    <FontAwesomeIcon style={{ fontSize: 16 }} icon={faPhone} className="mt-0.5 shrink-0 text-gold-400" aria-hidden /> {site.phone}
                                </a>
                            </p>
                            <p>
                                <a href={`mailto:${site.email}`} onClick={() => track('email')}
                                   className="flex gap-2 py-1.5 transition-colors hover:text-white">
                                    <FontAwesomeIcon style={{ fontSize: 16 }} icon={faEnvelope} className="mt-0.5 shrink-0 text-gold-400" aria-hidden /> {site.email}
                                </a>
                            </p>
                        </address>
                    </div>
                </div>

                <div className="mt-12 flex flex-col items-center justify-between gap-4 border-t border-ink-800 pt-6 text-xs text-ink-400 sm:flex-row">
                    <p>{t('© {year} {name}. All rights reserved.', { year, name: site.legal_name })}</p>
                    <p className="flex flex-wrap gap-x-4">
                        <Link href="/privacy-policy" className="py-2 transition-colors hover:text-white">{t('Privacy Policy')}</Link>
                        <Link href="/terms" className="py-2 transition-colors hover:text-white">{t('Terms of Use')}</Link>
                        <a href={`/${site.brochure}`} target="_blank" rel="noopener noreferrer"
                           onClick={() => track('brochure_download')} className="py-2 transition-colors hover:text-white">{t('Brochure')}</a>
                        <a href="/sitemap.xml" className="py-2 transition-colors hover:text-white">{t('Sitemap')}</a>
                    </p>
                </div>
            </div>
        </footer>
    );
}
