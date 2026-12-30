import FontAwesomeIcon from '../Components/FontAwesomeIcon';
import { faFileLines } from '@fortawesome/free-solid-svg-icons/faFileLines';
import { faShieldHalved } from '@fortawesome/free-solid-svg-icons/faShieldHalved';

import Accordion from '../Components/Accordion';
import ResponsiveImage from '../Components/ResponsiveImage';
import { useT } from '../i18n/useT';
import { trackCertificationView } from '../analytics';
import { Container, PageHero, SectionHeading } from '../Components/Ui';
import SiteLayout from '../Layouts/SiteLayout';

const publicPath = (path) => (path?.startsWith('/') ? path : `/${path}`);

export default function Quality({ seo, certifications, faqs, content }) {
    const { t } = useT();
    const certScans = [
        { image: content.cert_who_gmp_image, name: 'WHO-GMP Certificate', label: t('WHO-GMP Certificate') },
        { image: content.cert_iso_image, name: 'ISO 13485:2016 Certificate', label: t('ISO 13485:2016 Certificate') },
        { image: content.cert_gdp_image, name: 'Good Distribution Practices Certificate', label: t('Good Distribution Practices Certificate') },
        { image: content.cert_star_image, name: 'Star Export House Certificate of Recognition', label: t('Star Export House Certificate of Recognition') },
        { image: content.cert_rcmc_image, name: 'Registration cum Membership Certificate', label: t('Registration cum Membership Certificate') },
        { image: content.cert_iec_image, name: 'Importer-Exporter Code Certificate', label: t('Importer-Exporter Code Certificate') },
        { image: content.cert_gst_image, name: 'Goods and Services Tax Registration Certificate', label: t('Goods and Services Tax Registration Certificate') },
        { image: content.cert_udyam_image, name: 'Udyam Registration Certificate', label: t('Udyam Registration Certificate') },
        { image: content.cert_fssai_image, name: 'FSSAI Central License', label: t('FSSAI Central License') },
    ].filter((c) => c.image);

    return (
        <SiteLayout>
            <PageHero eyebrow={content.hero_eyebrow} breadcrumbs={[['Home', '/'], ['Quality & Certifications']]}
                title={content.hero_title}
                lead={content.hero_lead} />

            {/* Certifications grid */}
            <section className="py-16 sm:py-20">
                <Container>
                    <div className="mx-auto max-w-3xl text-center">
                        <p className="sr-only">{content.cred_eyebrow}</p>
                        <h2 className="t-h2 relative isolate text-balance text-ink-950">
                            <span aria-hidden className="section-outline">{content.cred_eyebrow}</span>
                            {content.cred_title}
                        </h2>
                        <p className="t-lead mt-4 text-pretty text-ink-600">{content.cred_lead}</p>
                    </div>
                    <div className="mt-12 grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
                        {certifications.map((c) => (
                            <article key={c.name} className="card-hover flex flex-col rounded-2xl border border-ink-100 bg-white p-7 shadow-card">
                                <div className="flex h-28 items-center justify-center rounded-xl bg-ink-50 p-4">
                                    {c.image ? (
                                        <ResponsiveImage src={c.image} alt={`${c.name} certificate image`} sizes="96px" loading="lazy"
                                             className="max-h-24 w-auto object-contain" />
                                    ) : (
                                        <FontAwesomeIcon style={{ fontSize: 44 }} icon={faShieldHalved} className="text-brand-600" aria-hidden />
                                    )}
                                </div>
                                <h3 className="mt-5 t-h4 text-ink-900">{c.name}</h3>
                                {c.issuer && <p className="mt-1 text-[13px] font-semibold uppercase tracking-[0.04em] text-brand-700">{c.issuer}</p>}
                                {c.description && <p className="mt-2 flex-1 text-[0.9375rem] leading-relaxed text-ink-600">{c.description}</p>}
                            </article>
                        ))}
                    </div>

                    {/* Certificate documents */}
                    {certScans.length > 0 && (
                        <div className="mt-12 grid gap-5 sm:grid-cols-2">
                            {certScans.map((c) => (
                                <figure key={c.label} className="card-hover rounded-2xl border border-ink-100 bg-white p-4 shadow-card">
                                    <a href={publicPath(c.image)} target="_blank" rel="noopener noreferrer" aria-label={`View ${c.label}`}
                                       onClick={() => trackCertificationView(c, 'quality_certificates')} className="block cursor-zoom-in rounded-xl focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600">
                                        <ResponsiveImage src={c.image} alt={`${c.label}, Nymak Pharma`}
                                             sizes="(min-width: 640px) 50vw, 100vw" loading="lazy"
                                             className="w-full rounded-xl border border-ink-100 object-contain" />
                                    </a>
                                    <figcaption className="mt-3 flex items-center gap-2 text-sm font-semibold text-ink-700">
                                        <FontAwesomeIcon style={{ fontSize: 15 }} icon={faFileLines} className="text-brand-600" aria-hidden /> {c.label}
                                    </figcaption>
                                </figure>
                            ))}
                        </div>
                    )}
                </Container>
            </section>

            {/* Quality system */}
            <section className="bg-ink-50 py-16 sm:py-20">
                <Container>
                    <div className="mx-auto mb-12 max-w-2xl text-center">
                        <h2 className="t-h2 relative isolate text-balance text-ink-950">
                            <span aria-hidden className="section-outline">{content.system_eyebrow || content.system_title}</span>
                            {content.system_title}
                        </h2>
                    </div>
                    <div className="grid gap-10 lg:grid-cols-2">
                    <div>
                        <div className="prose-nymak">
                            <p>{content.system_p1}</p>
                            <p>{content.system_p2}</p>
                            <p>{content.system_p3}</p>
                        </div>
                    </div>
                    {faqs?.length > 0 && (
                        <div>
                            <h3 className="mb-5 t-h3 text-ink-900">{content.faq_title}</h3>
                            <Accordion items={faqs} />
                        </div>
                    )}
                    </div>
                </Container>
            </section>

            {/* Regulatory & dossier services */}
            {(content.reg_p1 || content.reg_p2) && (
                <section className="py-16 sm:py-20">
                    <Container>
                        <SectionHeading eyebrow={content.reg_eyebrow} title={content.reg_title} />
                        <div className="prose-nymak mt-6 max-w-3xl">
                            {content.reg_p1 && <p>{content.reg_p1}</p>}
                            {content.reg_p2 && <p>{content.reg_p2}</p>}
                        </div>
                    </Container>
                </section>
            )}
        </SiteLayout>
    );
}
