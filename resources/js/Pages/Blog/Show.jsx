import FontAwesomeIcon from '../../Components/FontAwesomeIcon';
import { faLinkedin } from '@fortawesome/free-brands-svg-icons/faLinkedin';
import { faMedium } from '@fortawesome/free-brands-svg-icons/faMedium';
import { faArrowUpRightFromSquare } from '@fortawesome/free-solid-svg-icons/faArrowUpRightFromSquare';

import Markdown from '../../Components/Markdown';
import { PostCard } from '../../Components/Cards';
import { Breadcrumbs, ButtonLink, Container } from '../../Components/Ui';
import SiteLayout from '../../Layouts/SiteLayout';
import { useT } from '../../i18n/useT';

export default function BlogShow({ seo, post, related }) {
    const { t } = useT();
    const date = new Date(post.published_at).toLocaleDateString('en-GB', {
        day: 'numeric', month: 'long', year: 'numeric',
    });

    return (
        <SiteLayout>
            <article className="py-14 sm:py-20">
                <Container>
                    <div className="mx-auto max-w-3xl">
                        <Breadcrumbs items={[['Home', '/'], ['Blog', '/blog'], [post.title]]} />
                        <p className="text-xs font-semibold uppercase tracking-[0.04em] text-brand-700">{post.category}</p>
                        <h1 className="mt-3 t-page text-ink-950">
                            {post.title}
                        </h1>
                        <p className="mt-3 text-sm font-semibold text-ink-500">
                            <time dateTime={post.published_at}>{date}</time> · Nymak Pharma
                        </p>

                        {post.excerpt && (
                            <p className="mt-6 border-l-4 border-brand-500 pl-5 text-lg leading-relaxed text-ink-700">
                                {post.excerpt}
                            </p>
                        )}

                        <div className="mt-10">
                            <Markdown body={post.body} />
                        </div>

                        {(post.linkedin_url || post.medium_url) && (
                            <div className="mt-10 rounded-2xl border border-ink-100 bg-ink-50/70 p-5 sm:p-6">
                                <p className="t-eyebrow text-ink-500">{t('Also published on')}</p>
                                <div className="mt-3 flex flex-wrap gap-3">
                                    {post.linkedin_url && (
                                        <a href={post.linkedin_url} target="_blank" rel="noopener noreferrer"
                                           aria-label={t('Read this article on LinkedIn')}
                                           className="inline-flex items-center gap-2 rounded-lg border border-ink-200 bg-white px-4 py-2 text-sm font-bold text-ink-800 shadow-sm transition-[border-color,color,transform] duration-200 hover:-translate-y-0.5 hover:border-brand-300 hover:text-brand-800">
                                            <FontAwesomeIcon style={{ fontSize: 16 }} icon={faLinkedin} className="text-[#0a66c2]" aria-hidden />
                                            LinkedIn
                                            <FontAwesomeIcon style={{ fontSize: 11 }} icon={faArrowUpRightFromSquare} className="text-ink-300" aria-hidden />
                                        </a>
                                    )}
                                    {post.medium_url && (
                                        <a href={post.medium_url} target="_blank" rel="noopener noreferrer"
                                           aria-label={t('Read this article on Medium')}
                                           className="inline-flex items-center gap-2 rounded-lg border border-ink-200 bg-white px-4 py-2 text-sm font-bold text-ink-800 shadow-sm transition-[border-color,color,transform] duration-200 hover:-translate-y-0.5 hover:border-brand-300 hover:text-brand-800">
                                            <FontAwesomeIcon style={{ fontSize: 16 }} icon={faMedium} className="text-ink-950" aria-hidden />
                                            Medium
                                            <FontAwesomeIcon style={{ fontSize: 11 }} icon={faArrowUpRightFromSquare} className="text-ink-300" aria-hidden />
                                        </a>
                                    )}
                                </div>
                            </div>
                        )}

                        <div className="mt-12 rounded-2xl bg-gradient-to-br from-brand-700 to-brand-900 p-7 text-white">
                            <h2 className="t-h4">{t('Work with a WHO-GMP certified manufacturer')}</h2>
                            <p className="mt-2 text-sm text-brand-100">
                                {t('Product enquiries, distribution and partnership. Talk to our exports team.')}
                            </p>
                            <ButtonLink href="/contact" variant="light" className="mt-4">{t('Contact us')}</ButtonLink>
                        </div>
                    </div>
                </Container>
            </article>

            {related?.length > 0 && (
                <section className="border-t border-ink-100 bg-ink-50/50 py-14">
                    <Container>
                        <h2 className="t-h3 text-ink-900">{t('More from the journal')}</h2>
                        <div className="mt-6 grid gap-5 md:grid-cols-3">
                            {related.map((p) => <PostCard key={p.slug} post={p} />)}
                        </div>
                    </Container>
                </section>
            )}
        </SiteLayout>
    );
}
