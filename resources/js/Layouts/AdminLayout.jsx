import FontAwesomeIcon from '../Components/FontAwesomeIcon';
import { faBars } from '@fortawesome/free-solid-svg-icons/faBars';
import { faBox } from '@fortawesome/free-solid-svg-icons/faBox';
import { faCircleCheck } from '@fortawesome/free-solid-svg-icons/faCircleCheck';
import { faCircleQuestion } from '@fortawesome/free-solid-svg-icons/faCircleQuestion';
import { faFileLines } from '@fortawesome/free-solid-svg-icons/faFileLines';
import { faGaugeHigh } from '@fortawesome/free-solid-svg-icons/faGaugeHigh';
import { faGear } from '@fortawesome/free-solid-svg-icons/faGear';
import { faGlobe } from '@fortawesome/free-solid-svg-icons/faGlobe';
import { faInbox } from '@fortawesome/free-solid-svg-icons/faInbox';
import { faMagnifyingGlass } from '@fortawesome/free-solid-svg-icons/faMagnifyingGlass';
import { faNewspaper } from '@fortawesome/free-solid-svg-icons/faNewspaper';
import { faQuoteLeft } from '@fortawesome/free-solid-svg-icons/faQuoteLeft';
import { faRightFromBracket } from '@fortawesome/free-solid-svg-icons/faRightFromBracket';
import { faTag } from '@fortawesome/free-solid-svg-icons/faTag';
import { faTimeline } from '@fortawesome/free-solid-svg-icons/faTimeline';
import { faUsers } from '@fortawesome/free-solid-svg-icons/faUsers';
import { faXmark } from '@fortawesome/free-solid-svg-icons/faXmark';
import { Link, router, usePage } from '@inertiajs/react';

import { useEffect, useState } from 'react';
import Logo from '../Components/Logo';

const NAV = [
    { group: 'Overview', items: [
        { name: 'Dashboard', href: '/admin/dashboard', icon: faGaugeHigh },
        { name: 'Enquiries', href: '/admin/enquiries', icon: faInbox, badge: 'unread' },
    ]},
    { group: 'Catalogue', items: [
        { name: 'Products', href: '/admin/products', icon: faBox },
        { name: 'Categories', href: '/admin/categories', icon: faTag },
        { name: 'Markets', href: '/admin/markets', icon: faGlobe },
    ]},
    { group: 'Content', items: [
        { name: 'Articles', href: '/admin/posts', icon: faNewspaper },
        { name: 'FAQs', href: '/admin/faqs', icon: faCircleQuestion },
        { name: 'Testimonials', href: '/admin/testimonials', icon: faQuoteLeft },
        { name: 'Certifications', href: '/admin/certifications', icon: faCircleCheck },
        { name: 'Team', href: '/admin/team-members', icon: faUsers },
        { name: 'Client logos', href: '/admin/clients', icon: faCircleCheck },
        { name: 'Journey timeline', href: '/admin/journey', icon: faTimeline },
        { name: 'Page content', href: '/admin/pages', icon: faFileLines },
    ]},
    { group: 'System', items: [
        { name: 'SEO pages', href: '/admin/seo-pages', icon: faMagnifyingGlass },
        { name: 'Site settings', href: '/admin/settings', icon: faGear },
        { name: 'Admin users', href: '/admin/users', icon: faUsers },
    ]},
];

export default function AdminLayout({ title, children }) {
    const { auth, admin, flash } = usePage().props;
    const url = usePage().url;
    const [navOpen, setNavOpen] = useState(false);

    useEffect(() => setNavOpen(false), [url]);
    useEffect(() => { if (title) document.title = `${title} | Admin`; }, [title]);

    const isActive = (href) => url === href || url.startsWith(`${href}/`);

    const sidebar = (
        <div className="flex h-full flex-col">
            <div className="flex items-center justify-between border-b border-white/10 px-5 py-4">
                <Link href="/admin/dashboard" className="flex items-center gap-2.5">
                    <Logo light />
                </Link>
                <button type="button" onClick={() => setNavOpen(false)} className="p-1 text-ink-300 hover:text-white lg:hidden" aria-label="Close menu">
                    <FontAwesomeIcon style={{ fontSize: 20 }} icon={faXmark} />
                </button>
            </div>
            <nav aria-label="Admin" className="flex-1 space-y-5 overflow-y-auto px-3 pb-6 pt-2.5">
                {NAV.map((section) => (
                    <div key={section.group}>
                        <p className="px-2 pb-1.5 text-[10px] font-bold uppercase tracking-widest text-ink-500">{section.group}</p>
                        <ul className="space-y-0.5">
                            {section.items.map((item) => (
                                <li key={item.href}>
                                    <Link href={item.href}
                                          className={`flex items-center gap-2.5 rounded-lg px-2.5 py-2 text-sm font-semibold transition-colors ${
                                              isActive(item.href) ? 'bg-white/10 text-white' : 'text-ink-300 hover:bg-white/5 hover:text-white'
                                          }`}>
                                        <FontAwesomeIcon icon={item.icon} style={{ fontSize: 16 }} aria-hidden className="shrink-0" />
                                        <span className="flex-1">{item.name}</span>
                                        {item.badge === 'unread' && admin?.unreadEnquiries > 0 && (
                                            <span className="rounded-full bg-brand-500 px-1.5 py-0.5 text-[10px] font-bold text-white">
                                                {admin.unreadEnquiries}
                                            </span>
                                        )}
                                    </Link>
                                </li>
                            ))}
                        </ul>
                    </div>
                ))}
            </nav>
        </div>
    );

    return (
        <div className="min-h-screen bg-ink-50">
            {/* Mobile top bar */}
            <div className="sticky top-0 z-40 flex items-center justify-between gap-2 border-b border-ink-200 bg-white px-3 py-2.5 lg:hidden">
                <div className="flex items-center gap-0.5">
                    <button type="button" onClick={() => setNavOpen(true)} className="rounded-lg p-2 hover:bg-ink-100" aria-label="Open menu">
                        <FontAwesomeIcon style={{ fontSize: 20 }} icon={faBars} />
                    </button>
                    <Link href="/admin/dashboard" aria-label="Admin dashboard"><Logo size="sm" /></Link>
                </div>
                <span className="flex-1 truncate text-center text-sm font-bold text-ink-900">{title || 'Admin'}</span>
                <button type="button" onClick={() => router.post('/admin/logout')} className="rounded-lg p-2 text-ink-500 hover:bg-ink-100" aria-label="Log out">
                    <FontAwesomeIcon style={{ fontSize: 18 }} icon={faRightFromBracket} />
                </button>
            </div>

            {/* Sidebar - fixed on desktop, drawer on mobile */}
            <aside className={`fixed inset-y-0 left-0 z-50 w-64 bg-ink-950 transition-transform lg:translate-x-0 ${navOpen ? 'translate-x-0' : '-translate-x-full'}`}>
                {sidebar}
            </aside>
            {navOpen && <div className="fixed inset-0 z-40 bg-ink-950/50 lg:hidden" onClick={() => setNavOpen(false)} aria-hidden />}

            <div className="lg:pl-64">
                <header className="sticky top-0 z-30 hidden items-center justify-between border-b border-ink-200 bg-white px-8 py-3.5 lg:flex">
                    <h1 className="text-lg font-bold text-ink-900">{title}</h1>
                    <div className="flex items-center gap-4">
                        <Link href="/admin/profile" className="text-sm font-semibold text-ink-600 hover:text-ink-900">{auth?.user?.name}</Link>
                        <button type="button" onClick={() => router.post('/admin/logout')}
                                className="inline-flex items-center gap-1.5 rounded-lg border border-ink-200 px-3 py-1.5 text-xs font-bold text-ink-600 hover:bg-ink-50">
                            <FontAwesomeIcon style={{ fontSize: 13 }} icon={faRightFromBracket} aria-hidden /> Log out
                        </button>
                    </div>
                </header>

                <main className="mx-auto max-w-6xl px-4 py-8 sm:px-8">
                    {flash?.success && (
                        <div role="status" className="mb-6 rounded-xl border border-brand-200 bg-brand-50 px-4 py-3 text-sm font-semibold text-brand-900">
                            {flash.success}
                        </div>
                    )}
                    {children}
                </main>

                <footer className="mx-auto max-w-6xl px-4 pb-8 sm:px-8">
                    <div className="flex flex-col items-center justify-center gap-2 border-t border-ink-200 pt-6 sm:flex-row sm:gap-3">
                        <a href="https://hitee.ai" target="_blank" rel="noopener noreferrer"
                           className="inline-flex items-center gap-1.5 text-xs font-semibold text-ink-500 transition-colors hover:text-ink-800">
                            Crafted by
                            <img src="/images/brand/hitee-logo.png" alt="hitee.ai" width="61" height="16"
                                 className="h-4 w-auto" />
                        </a>
                    </div>
                </footer>
            </div>
        </div>
    );
}
