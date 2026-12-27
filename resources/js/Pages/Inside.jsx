import FontAwesomeIcon from '../Components/FontAwesomeIcon';
import { faArrowRight } from '@fortawesome/free-solid-svg-icons/faArrowRight';
import { faBox } from '@fortawesome/free-solid-svg-icons/faBox';
import { faLocationDot } from '@fortawesome/free-solid-svg-icons/faLocationDot';
import { faPills } from '@fortawesome/free-solid-svg-icons/faPills';
import { faShieldHalved } from '@fortawesome/free-solid-svg-icons/faShieldHalved';
import Link from '../i18n/LocaleLink';

import { useState } from 'react';
import JourneyTimeline from '../Components/JourneyTimeline';
import Markdown from '../Components/Markdown';
import MemberPortrait from '../Components/MemberPortrait';
import { CountUp, Reveal } from '../Components/Motion';
import { ButtonLink, Container } from '../Components/Ui';
import SiteLayout from '../Layouts/SiteLayout';
import { useT } from '../i18n/useT';

/**
 * Inside Nymak - the interactive company story (Experience mode).
 * Focal moment: the journey rail + the market explorer crossfade.
 * Every visible value comes from DB: content slots, stats, timeline,
 * portfolio markets, categories, leadership.
 */
export default function Inside({ seo, content, stats, timeline, portfolio, categories, leadership }) {
    const { t } = useT();
    const [active, setActive] = useState(0);
    const market = portfolio[active];

    return (
        <SiteLayout>
            {/* ── Act I · Arrival ─────────────────────────────── */}
            <section className="relative overflow-hidden bg-ink-950 py-20 text-white sm:py-28">
                <div aria-hidden className="absolute inset-0 opacity-[0.07]"
                     style={{ backgroundImage: 'radial-gradient(circle at 1px 1px, #fff 1px, transparent 0)', backgroundSize: '28px 28px' }} />
                <Container className="relative">
                    <Reveal className="reveal-clip">
                        <p className="text-xs font-semibold uppercase tracking-[0.04em] text-brand-300">{content.hero_eyebrow}</p>
                    </Reveal>
                    <Reveal delay={90}>
                        <h1 className="mt-4 max-w-4xl t-hero">
                            {content.hero_title}
                        </h1>
                    </Reveal>
                    <Reveal delay={180}>
                        <p className="mt-6 max-w-xl t-lead text-ink-300">{content.hero_lead}</p>
                    </Reveal>
                    <Reveal delay={260}>
                        <dl className="mx-auto mt-12 grid max-w-2xl grid-cols-2 gap-8 text-center sm:grid-cols-4">
                            {[['years', t('Years of Lifecare')], ['countries', t('Export Countries')],
                              ['containers_fy', t('Containers in FY 23-24')], ['products', t('Products in Portfolio')]]
                                .map(([key, label]) => (
                                    <div key={key}>
                                        <dt className="sr-only">{label}</dt>
                                        <dd className="t-figure text-white">
                                            <CountUp value={stats[key]} />
                                        </dd>
                                        <dd className="mt-1 text-xs font-semibold uppercase tracking-[0.04em] text-brand-300">{label}</dd>
                                    </div>
                                ))}
                        </dl>
                    </Reveal>
                </Container>
            </section>

            {/* ── Act II · The journey rail ────────────────────── */}
            <section className="py-16 sm:py-24">
                <Container>
                    <Reveal><p className="flex items-center justify-center gap-2.5 text-center text-xs font-semibold uppercase tracking-[0.04em] text-brand-700"><span className="h-px w-6 bg-brand-400" aria-hidden />{content.story_eyebrow}<span className="h-px w-6 bg-brand-400" aria-hidden /></p></Reveal>
                    <Reveal delay={60}><h2 className="mt-3 text-center t-h2 text-ink-950">{content.story_title}</h2></Reveal>

                    <div className="mt-14">
                        <JourneyTimeline items={timeline} />
                    </div>
                </Container>
            </section>

            {/* ── Act III · Market explorer ────────────────────── */}
            <section className="border-y border-ink-100 bg-ink-50/50 py-16 sm:py-24">
                <Container>
                    <Reveal><p className="flex items-center justify-center gap-2.5 text-center text-xs font-semibold uppercase tracking-[0.04em] text-brand-700"><span className="h-px w-6 bg-brand-400" aria-hidden />{content.explorer_eyebrow}<span className="h-px w-6 bg-brand-400" aria-hidden /></p></Reveal>
                    <Reveal delay={60}>
                        <h2 className="mx-auto mt-3 max-w-2xl text-center t-h2 text-ink-950">{content.explorer_title}</h2>
                    </Reveal>
                    <Reveal delay={110}><p className="mx-auto mt-4 max-w-xl text-center text-ink-600">{content.explorer_lead}</p></Reveal>

                    <div className="mt-10 grid gap-8 lg:grid-cols-[minmax(0,22rem)_1fr]">
                        {/* Selector rail - keyboard-navigable buttons */}
                        <Reveal>
                            <div className="flex flex-wrap gap-2 lg:flex-col lg:gap-1.5" role="tablist" aria-label="Markets">
                                {portfolio.map((m, i) => (
                                    <button key={m.name} role="tab" aria-selected={i === active}
                                            data-active={i === active}
                                            onClick={() => setActive(i)}
                                            className={`market-chip flex items-center gap-2 rounded-lg border px-3.5 py-2.5 text-sm font-semibold lg:w-full ${
                                                i === active
                                                    ? 'border-brand-700 bg-brand-700 text-white shadow-md shadow-brand-900/20'
                                                    : 'border-ink-200 bg-white text-ink-700 hover:border-brand-300 hover:text-brand-800'}`}>
                                        <FontAwesomeIcon style={{ fontSize: 14 }} icon={faLocationDot} className={i === active ? 'text-brand-200' : 'text-ink-500'} aria-hidden />
                                        {m.name}
                                        <span className={`ml-auto text-xs font-semibold uppercase tracking-[0.04em] ${i === active ? 'text-brand-200' : 'text-ink-500'}`}>
                                            {m.region}
                                        </span>
                                    </button>
                                ))}
                            </div>
                        </Reveal>

                        {/* Detail panel - crossfades on selection */}
                        <Reveal delay={80}>
                            {market && (
                                <div key={market.name}
                                     className="explorer-panel rounded-2xl border border-ink-100 bg-white p-7 shadow-card sm:p-9">
                                    <div className="flex flex-wrap items-center gap-3">
                                        <h3 className="t-h3 text-ink-950">{market.name}</h3>
                                        <span className="rounded-lg bg-brand-50 px-3 py-1 text-xs font-semibold uppercase tracking-[0.04em] text-ink-800">{market.region}</span>
                                    </div>
                                    {market.description && (
                                        <div className="prose-nymak mt-4 max-w-2xl text-ink-600">
                                            <Markdown body={market.description} />
                                        </div>
                                    )}
                                    {market.products.length > 0 ? (
                                        <div className="mt-6 border-t border-ink-100 pt-5">
                                            <p className="mb-3 flex items-center gap-1.5 text-xs font-semibold uppercase tracking-[0.04em] text-ink-500">
                                                <FontAwesomeIcon style={{ fontSize: 13 }} icon={faBox} aria-hidden /> Products supplied: {market.products.length}
                                            </p>
                                            <ul className="grid gap-2 sm:grid-cols-2">
                                                {market.products.map((p) => (
                                                    <li key={p.url}>
                                                        <Link href={p.url}
                                                              className="group flex items-center justify-between gap-2 rounded-lg border border-ink-100 bg-white px-3.5 py-2.5 text-sm font-semibold text-ink-800 transition-colors hover:border-brand-300 hover:bg-brand-50/50">
                                                            <span>{p.name}</span>
                                                            <FontAwesomeIcon style={{ fontSize: 14 }} icon={faArrowRight} className="shrink-0 text-ink-300 transition-transform group-hover:translate-x-0.5 group-hover:text-brand-600" aria-hidden />
                                                        </Link>
                                                    </li>
                                                ))}
                                            </ul>
                                        </div>
                                    ) : (
                                        <p className="mt-5 rounded-lg bg-ink-50 px-4 py-3 text-sm text-ink-500">
                                            Relationship active. Product registrations in progress.
                                        </p>
                                    )}
                                </div>
                            )}
                        </Reveal>
                    </div>
                </Container>
            </section>

            {/* ── Act IV · What we make ────────────────────────── */}
            <section className="py-16 sm:py-24">
                <Container>
                    <Reveal><p className="text-xs font-semibold uppercase tracking-[0.04em] text-brand-700">{t('The Portfolio')}</p></Reveal>
                    <div className="mt-8 divide-y divide-ink-100 border-y border-ink-100">
                        {categories.map((c, i) => (
                            <Reveal key={c.slug} delay={i * 50} className="h-full">
                                <Link href={`/product/${c.slug}`}
                                      className="group flex items-baseline justify-between gap-6 py-6 transition-colors hover:bg-brand-50/40 sm:px-4">
                                    <span className="flex items-baseline gap-5">
                                        <span className="grid h-10 w-10 shrink-0 translate-y-2 place-items-center rounded-xl bg-brand-50 text-ink-800 transition-colors group-hover:bg-brand-700 group-hover:text-white">
                                            <FontAwesomeIcon style={{ fontSize: 17 }} icon={faPills} aria-hidden />
                                        </span>
                                        <span>
                                            <span className="block t-h4 text-ink-900 group-hover:text-brand-800">{c.name}</span>
                                            {c.intro && <span className="mt-1 block max-w-xl text-sm leading-relaxed text-ink-500">{c.intro}</span>}
                                        </span>
                                    </span>
                                    <span className="flex shrink-0 items-center gap-3">
                                        <span className="text-xs font-semibold uppercase tracking-[0.04em] text-ink-500">{t('{n} items', { n: c.products_count })}</span>
                                        <FontAwesomeIcon style={{ fontSize: 16 }} icon={faArrowRight} className="text-ink-300 transition-transform group-hover:translate-x-1 group-hover:text-brand-700" aria-hidden />
                                    </span>
                                </Link>
                            </Reveal>
                        ))}
                    </div>
                </Container>
            </section>

            {/* ── Act V · Leadership strip ─────────────────────── */}
            <section className="border-t border-ink-100 py-16 sm:py-20">
                <Container>
                    <Reveal><p className="text-xs font-semibold uppercase tracking-[0.04em] text-brand-700">{t('Leadership')}</p></Reveal>
                    <div className="mt-8 grid gap-5 sm:grid-cols-2 lg:grid-cols-4">
                        {leadership.map((m, i) => (
                            <Reveal key={m.slug || m.name} delay={i * 60} className="h-full">
                                <LeaderCard m={m} i={i} />
                            </Reveal>
                        ))}
                    </div>
                    <Reveal delay={120}>
                        <Link href="/team" className="mt-6 inline-flex items-center gap-1.5 text-sm font-semibold text-brand-700 hover:underline">
                            Meet the full team <FontAwesomeIcon style={{ fontSize: 14 }} icon={faArrowRight} className="btn-arrow" aria-hidden />
                        </Link>
                    </Reveal>
                </Container>
            </section>

            {/* ── Closing CTA ──────────────────────────────────── */}
            <section className="bg-gradient-to-r from-brand-700 to-brand-900 py-16 text-white sm:py-20">
                <Container className="text-center">
                    <Reveal className="mx-auto max-w-2xl">
                        <FontAwesomeIcon style={{ fontSize: 28 }} icon={faShieldHalved} className="mx-auto text-brand-200" aria-hidden />
                        <h2 className="mt-4 t-h2">{content.cta_title}</h2>
                        <p className="mt-3 leading-relaxed text-brand-100">{content.cta_body}</p>
                    </Reveal>
                    <Reveal delay={100}>
                        <ButtonLink href="/contact" variant="light" className="mt-8">{t('Start a conversation')} <FontAwesomeIcon style={{ fontSize: 16 }} icon={faArrowRight} className="btn-arrow" aria-hidden /></ButtonLink>
                    </Reveal>
                </Container>
            </section>
        </SiteLayout>
    );
}

/** Leadership card - portrait band over name/role, matching the About
    and Team treatments; whole card links to the profile when one exists. */
function LeaderCard({ m, i }) {
    const body = (
        <>
            <div className="aspect-[4/3]">
                <MemberPortrait member={m} tone={i % 2 ? 'blue' : 'green'}
                                photoClass="h-32 w-32 sm:h-36 sm:w-36" initialClass="text-4xl" />
            </div>
            <div className="p-5">
                <p className="t-h4 leading-snug text-ink-900">{m.name}</p>
                <p className="mt-1 text-xs font-semibold uppercase tracking-[0.04em] text-brand-700">{m.role}</p>
                {m.has_page && (
                    <span className="mt-3 inline-flex items-center gap-1.5 text-sm font-semibold text-brand-700">
                        Full profile <FontAwesomeIcon style={{ fontSize: 14 }} icon={faArrowRight} className="btn-arrow" aria-hidden />
                    </span>
                )}
            </div>
        </>
    );
    const cls = 'card-hover block h-full overflow-hidden rounded-2xl border border-ink-100 bg-white shadow-card';
    return m.has_page
        ? <Link href={`/team/${m.slug}`} className={cls}>{body}</Link>
        : <div className={cls}>{body}</div>;
}
