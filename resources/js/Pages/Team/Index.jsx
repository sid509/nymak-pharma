import { FontAwesomeIcon } from '@fortawesome/react-fontawesome';
import { faArrowRight } from '@fortawesome/free-solid-svg-icons';
import Link from '../../i18n/LocaleLink';

import { Reveal } from '../../Components/Motion';
import { ButtonLink, Container, PageHero, SectionHeading } from '../../Components/Ui';
import SiteLayout from '../../Layouts/SiteLayout';
import TeamMemberCard from '../../Components/TeamMemberCard';
import { useT } from '../../i18n/useT';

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
                                <TeamMemberCard m={m} i={i} />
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
                                    <TeamMemberCard m={m} i={i} />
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
