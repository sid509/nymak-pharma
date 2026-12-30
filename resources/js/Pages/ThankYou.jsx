import { useEffect } from 'react';
import FontAwesomeIcon from '../Components/FontAwesomeIcon';
import { faCircleCheck } from '@fortawesome/free-solid-svg-icons/faCircleCheck';

import { ButtonLink, Container, PageHero } from '../Components/Ui';
import SiteLayout from '../Layouts/SiteLayout';
import { useT } from '../i18n/useT';
import { trackAnalyticsEvent } from '../analytics';

export default function ThankYou({ seo, name }) {
    const { t } = useT();

    // Conversion signal: HeadSync emits page_view for this SPA visit;
    // generate_lead is the recommended lead event on top.
    useEffect(() => {
        trackAnalyticsEvent('generate_lead', { method: 'form', page_path: window.location.pathname });
    }, []);

    return (
        <SiteLayout>
            <PageHero eyebrow={t('Enquiry received')} breadcrumbs={[['Home', '/'], [t('Thank You')]]}
                title={name ? t('Thank you, {name}!', { name }) : t('Thank you for your enquiry')}
                lead={t('Our exports team has received your message and will get back to you shortly - usually within one business day.')} />

            <section className="py-14 sm:py-20">
                <Container className="max-w-2xl">
                    <div className="rounded-2xl border border-ink-100 bg-white p-6 text-center shadow-card sm:p-10">
                        <FontAwesomeIcon style={{ fontSize: 40 }} icon={faCircleCheck} className="text-brand-600" aria-hidden />
                        <h2 className="t-h3 mt-4 text-ink-900">{t('What happens next?')}</h2>
                        <ol className="mt-6 space-y-3 text-left text-sm text-ink-600">
                            <li className="flex gap-3">
                                <span className="flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-brand-50 text-xs font-bold text-brand-700">1</span>
                                <span>{t('We review your enquiry and route it to the right exports contact.')}</span>
                            </li>
                            <li className="flex gap-3">
                                <span className="flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-brand-50 text-xs font-bold text-brand-700">2</span>
                                <span>{t('You receive a reply at the email address you provided.')}</span>
                            </li>
                            <li className="flex gap-3">
                                <span className="flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-brand-50 text-xs font-bold text-brand-700">3</span>
                                <span>{t('If needed, we set up a call to discuss specifications, documentation or pricing.')}</span>
                            </li>
                        </ol>
                        <div className="mt-8 flex flex-col justify-center gap-3 sm:flex-row">
                            <ButtonLink href="/products">{t('Browse the product catalogue')}</ButtonLink>
                            <ButtonLink href="/" variant="outline">{t('Back to home')}</ButtonLink>
                        </div>
                    </div>
                </Container>
            </section>
        </SiteLayout>
    );
}
