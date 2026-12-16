import Link from '../i18n/LocaleLink';
import { useT } from '../i18n/useT';

/**
 * Responsive product specification table. On small screens it scrolls
 * horizontally inside its own container rather than breaking the page.
 */
export default function SpecTable({ products, mode = 'strength' }) {
    const { t } = useT();
    const headers = mode === 'specimen'
        ? ['Product Name', 'Specimen']
        : mode === 'compact'
            ? ['Product Name']
            : ['Product Name', 'Strength', 'Pack Size'];

    return (
        <div className="overflow-x-auto rounded-xl border border-ink-100" role="region" aria-label={t('Product list')} tabIndex={0}>
            <table className={`spec-table w-full ${mode === 'compact' ? 'min-w-[320px]' : 'min-w-[520px]'} text-sm`}>
                <thead>
                    <tr>
                        {headers.map((h) => <th key={h} scope="col">{t(h)}</th>)}
                        <th scope="col" className="w-24"><span className="sr-only">{t('Details')}</span></th>
                    </tr>
                </thead>
                <tbody>
                    {products.map((p, i) => {
                        const specification = [...new Set([p.strength, p.pack_size].filter(Boolean))].join(' · ');

                        return (
                            <tr key={i} className="bg-white transition-colors hover:bg-brand-50/40">
                                <td className="font-semibold text-ink-900">
                                    {p.url ? (
                                        <Link href={p.url} className="text-brand-800 underline-offset-2 hover:underline">{p.name}</Link>
                                    ) : <span>{p.name}</span>}
                                    {mode === 'compact' && specification && (
                                        <span className="mt-1 block text-xs font-medium leading-relaxed text-ink-500">{specification}</span>
                                    )}
                                </td>
                                {mode === 'specimen' ? (
                                    <td className="text-ink-600">{p.specimen || '-'}</td>
                                ) : mode === 'strength' && (
                                    <>
                                        <td className="text-ink-600">{p.strength || '-'}</td>
                                        <td className="text-ink-600">{p.pack_size || '-'}</td>
                                    </>
                                )}
                                <td className="text-right">
                                    {p.url && (
                                        <Link href={p.url} className="text-xs font-semibold text-brand-700 hover:text-brand-800">
                                            {t('View')}
                                        </Link>
                                    )}
                                </td>
                            </tr>
                        );
                    })}
                </tbody>
            </table>
        </div>
    );
}
