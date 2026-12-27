import Link from '../i18n/LocaleLink';
import ResponsiveImage from './ResponsiveImage';

const initials = (name) => name.replace('Mr. ', '').replace('Ms. ', '').split(' ').map((w) => w[0]).slice(0, 2).join('');

/** Team card: centered circular portrait, name, designation and bio excerpt. */
export default function TeamMemberCard({ m }) {
    const member = { ...m, initials: m.initials || initials(m.name) };
    const portrait = member.photo ? (
        <ResponsiveImage src={member.photo} alt={member.name} sizes="112px" loading="lazy"
             className="h-28 w-28 rounded-full object-cover object-top" />
    ) : (
        <span className="flex h-28 w-28 items-center justify-center rounded-full bg-brand-700 text-3xl font-bold text-white">{member.initials}</span>
    );

    return (
        <div className="card-hover flex h-full flex-col items-center rounded-2xl border border-ink-100 bg-white px-6 pb-6 pt-8 text-center shadow-card">
            <div className="rounded-full p-1 ring-2 ring-brand-500">
                {m.has_page ? <Link href={`/team/${m.slug}`} aria-label={`View ${m.name}'s profile`}>{portrait}</Link> : portrait}
            </div>
            <h3 className="mt-5 text-lg font-semibold text-ink-900">
                {m.has_page ? <Link href={`/team/${m.slug}`} className="hover:text-brand-700">{m.name}</Link> : m.name}
            </h3>
            <p className="mt-1 text-xs font-extrabold tracking-[0.02em] text-ink-900">{m.role}</p>
            {m.excerpt && <p className="mt-3 flex-1 text-[0.875rem] italic leading-relaxed text-ink-500">{m.excerpt}</p>}
        </div>
    );
}
