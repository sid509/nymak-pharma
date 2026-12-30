import FontAwesomeIcon from '../../Components/FontAwesomeIcon';
import { faArrowRight } from '@fortawesome/free-solid-svg-icons/faArrowRight';
import { faBuilding } from '@fortawesome/free-solid-svg-icons/faBuilding';
import { faEnvelope } from '@fortawesome/free-solid-svg-icons/faEnvelope';
import { faGlobe } from '@fortawesome/free-solid-svg-icons/faGlobe';
import { faHandshake } from '@fortawesome/free-solid-svg-icons/faHandshake';
import { faLocationDot } from '@fortawesome/free-solid-svg-icons/faLocationDot';
import { faPhone } from '@fortawesome/free-solid-svg-icons/faPhone';
import { faRoute } from '@fortawesome/free-solid-svg-icons/faRoute';
import { faStar } from '@fortawesome/free-solid-svg-icons/faStar';
import { usePage } from "@inertiajs/react";
import { Reveal } from '../../Components/Motion';
import ResponsiveImage from '../../Components/ResponsiveImage';
import { ButtonLink, Container, CountryFlag, PageHero, SectionHeading, Stat, WhatsAppIcon } from '../../Components/Ui';
import WorldMap from '../../Components/WorldMap';
import SiteLayout from '../../Layouts/SiteLayout';
import { useT } from '../../i18n/useT';
import { trackContactClick } from '../../analytics';

export default function MarketsIndex({ seo, markets, offices, content }) {
    const { t } = useT();
    const { site } = usePage().props;
    const regions = [...new Set(markets.map((m) => m.region).filter(Boolean))];

    return (
        <SiteLayout>
            <PageHero eyebrow={content.hero_eyebrow} breadcrumbs={[['Home', '/'], ['Global Presence']]}
                title={content.hero_title}
                lead={content.hero_lead} tone="dark" align="center">
                <dl className="mx-auto mt-10 grid max-w-3xl grid-cols-2 gap-3 text-left sm:grid-cols-4">
                    {[
                        [faGlobe, `${markets.length}+`, t('Countries served')],
                        [faRoute, regions.length, t('Regions')],
                        [faStar, markets.filter((m) => m.featured).length || markets.length, t('Key markets')],
                        [faBuilding, offices.length, t('Group companies')],
                    ].map(([Icon, value, label]) => (
                        <div key={label} className="rounded-xl border border-white/10 bg-white/5 px-4 py-3 backdrop-blur-sm">
                            <p className="flex items-center gap-2 text-lg font-semibold text-white">
                                <FontAwesomeIcon icon={Icon} style={{ fontSize: 15 }} className="text-brand-300" aria-hidden />{value}
                            </p>
                            <dt className="mt-0.5 text-xs font-semibold uppercase tracking-[0.04em] text-white/50">{label}</dt>
                        </div>
                    ))}
                </dl>
            </PageHero>

            {/* Pinboard map + detail panel - the map hangs like the global-
                presence wall: warm board, matte pins, legend below. */}
            <section className="py-16 sm:py-20">
                <Container wide>
                    <SectionHeading eyebrow={content.map_eyebrow} title={content.map_title} lead={content.map_lead} />

                    <div className="mx-auto mt-10 max-w-5xl">
                        <Reveal>
                            <div className="pinboard-frame rounded-2xl p-3 shadow-card sm:p-5">
                                <WorldMap markets={markets} offices={offices} />
                                <ul className="mt-4 flex flex-wrap items-center justify-center gap-x-8 gap-y-2 text-xs font-semibold uppercase tracking-[0.06em] text-ink-500" aria-label="Legend">
                                    <li className="flex items-center gap-2"><span className="legend-pin bg-[#c9a24f]" aria-hidden />{t('Our Presence')}</li>
                                    <li className="flex items-center gap-2"><span className="legend-pin bg-[#4f7ba0]" aria-hidden />{t('Ethical Markets')}</li>
                                    <li className="flex items-center gap-2"><span className="legend-pin bg-[#5d8f5f]" aria-hidden />{t('Partner Markets')}</li>
                                </ul>
                            </div>
                        </Reveal>
                    </div>

                    {/* Region-grouped list - the same markets, reachable without the map */}
                    <div className="mt-14 grid gap-8 sm:grid-cols-2 lg:grid-cols-4">
                        {regions.map((region, i) => (
                            <Reveal key={region} delay={Math.min(i * 50, 200)} className="h-full">
                                <h3 className="text-xs font-semibold uppercase tracking-[0.04em] text-brand-700">{region}</h3>
                                <ul className="mt-3 space-y-1.5">
                                    {markets.filter((m) => m.region === region).map((m) => (
                                        <li key={m.slug}>
                                            <div className={`flex w-full items-center gap-2 rounded-lg border px-3 py-2 text-sm font-semibold ${
                                                m.featured ? 'border-brand-200 bg-brand-50/50 text-ink-800' : 'border-ink-100 bg-white text-ink-700'}`}>
                                                <CountryFlag iso={m.iso_code} className="h-3.5 w-5 rounded-[2px]" iconClass="h-3.5 w-3.5 text-ink-500" />
                                                {m.name}
                                            </div>
                                        </li>
                                    ))}
                                </ul>
                            </Reveal>
                        ))}
                    </div>
                </Container>
            </section>

            {/* How we reach markets - the three pin categories in words */}
            {(content.presence_p1 || content.presence_p2 || content.presence_p3 || content.presence_p4 || content.presence_p5 || content.presence_p6) && (
                <section className="border-t border-ink-100 bg-ink-50/50 py-16 sm:py-20">
                    <Container>
                        <SectionHeading eyebrow={content.presence_eyebrow} title={content.presence_title} />
                        <div className="prose-nymak mt-6 max-w-3xl">
                            {content.presence_p1 && <p>{content.presence_p1}</p>}
                            {content.presence_p2 && <p>{content.presence_p2}</p>}
                            {content.presence_p3 && <p>{content.presence_p3}</p>}
                            {content.presence_p4 && <p>{content.presence_p4}</p>}
                            {content.presence_p5 && <p>{content.presence_p5}</p>}
                            {content.presence_p6 && <p>{content.presence_p6}</p>}
                        </div>
                    </Container>
                </section>
            )}

            {/* Export footprint */}
            <section className="bg-ink-950 py-16 text-white sm:py-20">
                <Container wide>
                    <div className="mx-auto max-w-2xl text-center">
                        <p className="mb-3 flex items-center justify-center gap-2.5 text-xs font-semibold uppercase tracking-[0.04em] text-brand-300">
                            <span className="h-px w-6 bg-brand-400" aria-hidden />{content.footprint_eyebrow}<span className="h-px w-6 bg-brand-400" aria-hidden />
                        </p>
                        <h2 className="t-h2">{content.footprint_title}</h2>
                        <p className="mt-4 leading-relaxed text-ink-200">{content.footprint_body}</p>
                    </div>
                    <div className="mt-10 grid grid-cols-2 gap-4 lg:grid-cols-4">
                        {content.footprint_stats.map((s) => (
                            <div key={s.label} className="rounded-2xl border border-ink-800 bg-ink-900/60 p-6 transition-[transform,border-color,background-color] duration-200 ease-out hover:-translate-y-1 hover:border-brand-500/50 hover:bg-ink-900">
                                <Stat value={s.value} label={s.label} />
                            </div>
                        ))}
                    </div>
                </Container>
            </section>

            {/* Group companies - our offices and the partner entities on the ground */}
            <section id="offices" className="scroll-mt-24 py-16 sm:py-20">
                <Container wide>
                    <SectionHeading eyebrow={content.offices_eyebrow} title={content.offices_title} />
                    <div className="mt-10 grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
                        {offices.map((o) => (
                            <address key={o.name} className="card-hover rounded-2xl border border-ink-100 bg-white p-6 not-italic shadow-card">
                                <h3 className="flex items-start gap-2 t-h4 text-ink-900">
                                    <FontAwesomeIcon style={{ fontSize: 17 }} icon={faBuilding} className="mt-0.5 shrink-0 text-brand-700" aria-hidden />{o.name}
                                </h3>
                                {o.image && <ResponsiveImage src={o.image} alt={`${o.name} logo`} sizes="120px" className="mt-4 h-9 w-auto object-contain" loading="lazy" />}
                                <p className="mt-3 text-[0.9375rem] leading-relaxed text-ink-600">{o.address}</p>
                                {o.map_url && (
                                    <a href={o.map_url} target="_blank" rel="noopener noreferrer"
                                       className="mt-2 inline-flex items-center gap-2 text-[0.9375rem] font-semibold text-brand-700 hover:underline">
                                        <FontAwesomeIcon style={{ fontSize: 13 }} icon={faLocationDot} aria-hidden />{t('Get directions')}
                                    </a>
                                )}
                                {(o.phone || o.phone_alt) && (
                                    <p className="mt-3 flex items-center gap-2 text-[0.9375rem] font-semibold text-ink-800">
                                        <FontAwesomeIcon style={{ fontSize: 14 }} icon={faPhone} className="text-brand-600" aria-hidden />{[o.phone, o.phone_alt].filter(Boolean).join(' · ')}
                                    </p>
                                )}
                                {o.email && (
                                    <a href={`mailto:${o.email}`} onClick={() => trackContactClick('email', 'global_presence')} className="mt-1.5 flex items-center gap-2 text-[0.9375rem] font-semibold text-brand-700 hover:underline">
                                        <FontAwesomeIcon style={{ fontSize: 14 }} icon={faEnvelope} aria-hidden />{o.email}
                                    </a>
                                )}
                            </address>
                        ))}
                    </div>
                    <div className="group relative mt-12 overflow-hidden rounded-2xl bg-gradient-to-br from-brand-700 via-brand-800 to-ink-950 p-8 text-center text-white sm:p-12">
                        <div className="absolute -right-20 -top-20 h-64 w-64 rounded-full border border-white/10 transition-transform duration-700 group-hover:scale-110" aria-hidden />
                        <div className="absolute -bottom-24 -left-16 h-56 w-56 rounded-full border border-white/10 transition-transform duration-700 group-hover:scale-110" aria-hidden />
                        <div className="absolute inset-0 bg-[radial-gradient(50%_70%_at_50%_0%,rgba(255,255,255,0.10),transparent)]" aria-hidden />
                        <div className="relative">
                            <span className="mx-auto flex h-12 w-12 items-center justify-center rounded-full border border-white/15 bg-white/10 text-brand-200 backdrop-blur-sm">
                                <FontAwesomeIcon style={{ fontSize: 22 }} icon={faHandshake} aria-hidden />
                            </span>
                            <h2 className="mt-4 t-h3">{content.cta_title}</h2>
                            <p className="mx-auto mt-2 max-w-xl text-sm leading-relaxed text-brand-100">
                                {content.cta_body}
                            </p>
                            <div className="mt-6 flex flex-wrap items-center justify-center gap-3">
                                <ButtonLink href="/contact" variant="light">
                                    {content.cta_label} <FontAwesomeIcon style={{ fontSize: 15 }} icon={faArrowRight} className="btn-arrow" aria-hidden />
                                </ButtonLink>
                                {site.whatsapp && (
                                    <ButtonLink href={`https://wa.me/${site.whatsapp}`} variant="outlineLight" external target="_blank" rel="noopener noreferrer" onClick={() => trackContactClick('whatsapp', 'global_presence')}>
                                        <WhatsAppIcon size={15} /> {content.cta_alt_label}
                                    </ButtonLink>
                                )}
                            </div>
                        </div>
                    </div>
                </Container>
            </section>
        </SiteLayout>
    );
}
