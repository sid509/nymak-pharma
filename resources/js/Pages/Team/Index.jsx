import { usePage } from '@inertiajs/react';
import { FontAwesomeIcon } from '@fortawesome/react-fontawesome';
import { faArrowRight } from '@fortawesome/free-solid-svg-icons';
import Link from '../../i18n/LocaleLink';

import { Reveal } from '../../Components/Motion';
import { ButtonLink, Container, PageHero, SectionHeading } from '../../Components/Ui';
import SocialIcon from '../../Components/SocialIcons';
import SiteLayout from '../../Layouts/SiteLayout';
import { useT } from '../../i18n/useT';

function MemberCard({ m }) {
    const { site = {} } = usePage().props;
    const socials = site.socials || {};
    const socialOrder = ['facebook', 'x', 'instagram', 'linkedin', 'youtube'].filter((name) => socials[name]);
    const portrait = m.photo ? (
        <img src={`/${m.photo}`} alt={m.name} width="224" height="224" loading="lazy" className="h-28 w-28 rounded-full object-cover object-top" />
    ) : (
        <span className="flex h-28 w-28 items-center justify-center rounded-full bg-brand-700 text-3xl font-bold text-white">{m.initials}</span>
    );
    return (
        <div className="card-hover flex h-full flex-col items-center rounded-2xl border border-ink-100 bg-white px-6 pb-6 pt-8 text-center shadow-card">
            <div className="rounded-full p-1 ring-2 ring-[#e6b89f]">
                {m.has_page ? <Link href={`/team/${m.slug}`} aria-label={`View ${m.name}'s profile`}>{portrait}</Link> : portrait}
            </div>
            <h3 className="mt-5 text-lg font-semibold text-ink-900">{m.has_page ? <Link href={`/team/${m.slug}`} className="hover:text-brand-700">{m.name}</Link> : m.name}</h3>
            {m.excerpt && <p className="mt-3 flex-1 text-[0.875rem] italic leading-relaxed text-ink-500">{m.excerpt}</p>}
            <p className="mt-3 text-xs font-extrabold tracking-[0.02em] text-ink-900">{m.role}</p>
            {socialOrder.length > 0 && <div className="mt-4 flex items-center justify-center gap-3 text-ink-900">{socialOrder.map((name) => <a key={name} href={socials[name]} target="_blank" rel="noopener noreferrer" aria-label={`${site.short_name || 'Nymak Pharma'} on ${name}`} className="transition-colors hover:text-brand-700"><SocialIcon name={name} size={15} /></a>)}</div>}
        </div>
    );
}

export default function TeamIndex({ seo, leadership, members, content }) {
    const { t } = useT();
    return (
        <SiteLayout>
            <PageHero eyebrow={content.hero_eyebrow} breadcrumbs={[['Home', '/'], ['Team']]}
                title={content.hero_title} lead={content.hero_lead} />

            <section className="py-14 sm:py-20">
                <Container>
                    <SectionHeading eyebrow={content.leadership_eyebrow} title={content.leadership_title} />
                    <div className="mt-10 grid gap-5 grid-cols-2 lg:grid-cols-4">
                        {leadership.map((m, i) => (
                            <Reveal key={m.slug || m.name} delay={i * 60} className="h-full">
                                <MemberCard m={m} i={i} />
                            </Reveal>
                        ))}
                    </div>
                </Container>
            </section>

            {members.length > 0 && (
                <section className="border-t border-ink-100 bg-ink-50/50 py-14 sm:py-20">
                    <Container>
                        <SectionHeading eyebrow={content.team_eyebrow} title={content.team_title} />
                        <div className="mt-10 grid gap-5 grid-cols-2 lg:grid-cols-4">
                            {members.map((m, i) => (
                                <Reveal key={m.slug || m.name} delay={i * 50} className="h-full">
                                    <MemberCard m={m} i={i} />
                                </Reveal>
                            ))}
                        </div>
                    </Container>
                </section>
            )}

            {/* Closing CTA - the page shouldn't end on a grid */}
            <section className="py-14 sm:py-16">
                <Container className="text-center">
                    <h2 className="t-h3 text-ink-950">{t('Partnerships start with a conversation')}</h2>
                    <p className="mx-auto mt-3 max-w-xl text-sm leading-relaxed text-ink-600">
                        {t('Distributors, hospitals and health programmes work directly with this team. Tell us your market and requirement.')}
                    </p>
                    <div className="mt-6 flex flex-wrap justify-center gap-3">
                        <ButtonLink href="/contact">{t('Contact our team')} <FontAwesomeIcon style={{ fontSize: 15 }} icon={faArrowRight} className="btn-arrow" aria-hidden /></ButtonLink>
                        <ButtonLink href="/about" variant="outline">{t('About Nymak')}</ButtonLink>
                    </div>
                </Container>
            </section>
        </SiteLayout>
    );
}
