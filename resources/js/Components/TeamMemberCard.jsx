import { usePage } from '@inertiajs/react';

import Link from '../i18n/LocaleLink';
import SocialIcon from './SocialIcons';

const initials = (name) => name.replace('Mr. ', '').replace('Ms. ', '').split(' ').map((w) => w[0]).slice(0, 2).join('');

/** Team card: centered circular portrait, bio excerpt, role, and social links. */
export default function TeamMemberCard({ m, i = 0 }) {
    const { site = {} } = usePage().props;
    const companySocials = site.socials || {};
    const member = { ...m, initials: m.initials || initials(m.name) };
    const networks = ['facebook', 'x', 'instagram', 'linkedin', 'youtube'];
    const socialOrder = networks.filter((name) => member.socials?.[name] || companySocials[name]);
    const socialUrl = (name) => member.socials?.[name] || companySocials[name];
    const ringTone = i % 2 ? 'ring-gold-500' : 'ring-brand-500';

    const portrait = member.photo ? (
        <img src={`/${member.photo}`} alt={member.name} width="224" height="224" loading="lazy"
             className="h-28 w-28 rounded-full object-cover object-top" />
    ) : (
        <span className="flex h-28 w-28 items-center justify-center rounded-full bg-brand-700 text-3xl font-bold text-white">{member.initials}</span>
    );

    return (
        <div className="card-hover flex h-full flex-col items-center rounded-2xl border border-ink-100 bg-white px-6 pb-6 pt-8 text-center shadow-card">
            <div className={`rounded-full p-1 ring-2 ${ringTone}`}>
                {m.has_page ? <Link href={`/team/${m.slug}`} aria-label={`View ${m.name}'s profile`}>{portrait}</Link> : portrait}
            </div>
            <h3 className="mt-5 text-lg font-semibold text-ink-900">
                {m.has_page ? <Link href={`/team/${m.slug}`} className="hover:text-brand-700">{m.name}</Link> : m.name}
            </h3>
            {m.excerpt && <p className="mt-3 flex-1 text-[0.875rem] italic leading-relaxed text-ink-500">{m.excerpt}</p>}
            <p className="mt-3 text-xs font-extrabold tracking-[0.02em] text-ink-900">{m.role}</p>
            {socialOrder.length > 0 && (
                <div className="mt-4 flex items-center justify-center gap-3 text-ink-900">
                    {socialOrder.map((name) => (
                        <a key={name} href={socialUrl(name)} target="_blank" rel="noopener noreferrer" aria-label={`${m.name} on ${name}`}
                           className="transition-colors hover:text-brand-700">
                            <SocialIcon name={name} size={15} />
                        </a>
                    ))}
                </div>
            )}
        </div>
    );
}
