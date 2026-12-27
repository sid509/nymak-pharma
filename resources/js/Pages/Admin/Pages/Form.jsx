import FontAwesomeIcon from '../../../Components/FontAwesomeIcon';
import { faFloppyDisk } from '@fortawesome/free-solid-svg-icons/faFloppyDisk';
import { faSpinner } from '@fortawesome/free-solid-svg-icons/faSpinner';
import { Link, useForm } from '@inertiajs/react';

import Field, { inputCls } from '../../../Components/Admin/Field';
import AdminLayout from '../../../Layouts/AdminLayout';

const TRANSLATABLE = ['text', 'textarea', 'richtext'];
const LOCALES = [['fr', 'FR'], ['es', 'ES']];

function JourneyPartnerLogoFields({ partners, form }) {
    const setAt = (key, index, value) => {
        const values = [...(form.data[key] || [])];
        values[index] = value;
        form.setData(key, values);
    };

    const selectFile = (index, file, partner) => {
        setAt('journey_partner_logos', index, file);
        setAt('journey_partner_logo_names', index, partner.name || '');
        if (file) {
            setAt('remove_journey_partner_logos', index, false);
        }
    };

    const toggleRemove = (index, checked, partner) => {
        setAt('remove_journey_partner_logos', index, checked);
        setAt('journey_partner_logo_names', index, partner.name || '');
    };

    return (
        <section className="mt-3 rounded-xl border border-ink-200 bg-ink-50/60 p-4" aria-labelledby="journey-partner-logos-heading">
            <h2 id="journey-partner-logos-heading" className="text-xs font-bold uppercase tracking-wider text-ink-600">Affiliate company logos</h2>
            <p className="mt-1 text-xs text-ink-500">
                Optional logos shown above the Our Journey timeline. Upload a replacement or remove the current logo, then save page content.
            </p>
            {partners.length === 0 ? (
                <p className="mt-3 rounded-lg border border-amber-200 bg-amber-50 p-3 text-xs font-semibold text-amber-800">
                    Logo controls will appear when the JSON above is a valid array of companies.
                </p>
            ) : (
                <div className="mt-4 space-y-3">
                    {partners.map((partner, index) => {
                        const selected = form.data.journey_partner_logos?.[index];
                        const error = form.errors[`journey_partner_logos.${index}`];
                        const name = partner.name || `Company ${index + 1}`;

                        return (
                            <div key={`${name}-${index}`} className="rounded-lg border border-ink-200 bg-white p-3">
                                <div className="flex flex-col gap-3 sm:flex-row sm:items-center">
                                    <div className="flex min-w-0 flex-1 items-center gap-3">
                                        <span className="flex h-12 w-24 shrink-0 items-center justify-center rounded-lg border border-ink-100 bg-white p-1.5">
                                            {partner.image ? (
                                                <img src={`/${partner.image}`} alt={`${name} logo`} className="max-h-10 max-w-full object-contain" />
                                            ) : (
                                                <span className="text-[0.65rem] font-bold uppercase tracking-wider text-ink-300">No logo</span>
                                            )}
                                        </span>
                                        <div className="min-w-0">
                                            <p className="truncate text-sm font-semibold text-ink-900">{name}</p>
                                            <p className="text-xs text-ink-500">Shown in the Our Journey companies row</p>
                                        </div>
                                    </div>
                                    <div className="sm:w-64">
                                        <label htmlFor={`journey-partner-logo-${index}`} className="sr-only">Upload {name} logo</label>
                                        <input id={`journey-partner-logo-${index}`} type="file" accept="image/jpeg,image/png,image/webp"
                                               onChange={(e) => selectFile(index, e.target.files[0] || null, partner)}
                                               className={`${inputCls} text-xs file:mr-3 file:rounded-md file:border-0 file:bg-brand-50 file:px-3 file:py-1.5 file:text-xs file:font-bold file:text-brand-800`} />
                                    </div>
                                </div>
                                <div className="mt-2 flex flex-wrap items-center gap-x-4 gap-y-1">
                                    {selected && <p className="text-xs font-semibold text-brand-700">Selected: {selected.name}</p>}
                                    {partner.image && (
                                        <label className="flex items-center gap-2 text-xs font-semibold text-ink-600">
                                            <input type="checkbox" checked={!!form.data.remove_journey_partner_logos?.[index]}
                                                   onChange={(e) => toggleRemove(index, e.target.checked, partner)}
                                                   className="h-3.5 w-3.5 rounded border-ink-300 text-brand-700 focus:ring-brand-500" />
                                            Remove current logo
                                        </label>
                                    )}
                                </div>
                                {error && <p className="mt-1.5 text-xs font-semibold text-red-600" role="alert">{error}</p>}
                            </div>
                        );
                    })}
                </div>
            )}
        </section>
    );
}

/**
 * Page content editor - renders the page's slot schema. Image slots upload
 * files (stored path overrides the default); text slots save verbatim;
 * clearing a text field restores its default. Toggles show/hide sections;
 * richtext slots use the WYSIWYG editor. Text/textarea/richtext slots also
 * carry optional French/Spanish values for the /fr and /es site.
 */
export default function PageForm({ page, fields, values, stored, i18nValues = {} }) {
    const initial = Object.fromEntries(fields.map((f) => [
        f.name,
        f.type === 'image' ? null
            : f.type === 'json' ? JSON.stringify(values[f.name] ?? [], null, 2)
            : f.type === 'toggle' ? !!values[f.name]
            : values[f.name] ?? '',
    ]));
    const initialPartners = Array.isArray(values.journey_partners) ? values.journey_partners : [];
    // i18n.<slot>.<locale> mirrors PageContent's JSON column shape per field.
    const i18n = Object.fromEntries(fields.filter((f) => TRANSLATABLE.includes(f.type)).map((f) => [
        f.name,
        { fr: i18nValues[f.name]?.fr?.value ?? '', es: i18nValues[f.name]?.es?.value ?? '' },
    ]));
    const form = useForm({
        ...initial,
        i18n,
        journey_partner_logos: initialPartners.map(() => null),
        remove_journey_partner_logos: initialPartners.map(() => false),
        journey_partner_logo_names: initialPartners.map((partner) => partner.name || ''),
        _method: 'PUT',
    });

    let journeyPartners = [];
    try {
        const parsed = JSON.parse(form.data.journey_partners || '[]');
        journeyPartners = Array.isArray(parsed) ? parsed.filter((partner) => partner && typeof partner === 'object') : [];
    } catch {
        journeyPartners = [];
    }

    const submit = (e) => {
        e.preventDefault();
        form.post(`/admin/pages/${page.key}`, { forceFormData: true });
    };

    return (
        <AdminLayout title={`Content: ${page.label}`}>
            <form onSubmit={submit} className="max-w-3xl space-y-5 rounded-2xl border border-ink-200 bg-white p-6 sm:p-8">
                <p className="text-xs text-ink-500">
                    Changes publish immediately to the live page. Clear a text field to restore its default.
                    Where you see <code className="rounded bg-ink-50 px-1">{'{category}'}</code> or <code className="rounded bg-ink-50 px-1">{'{count}'}</code>, the live page fills in the real value.
                    FR/ES fields are optional; blank falls back to English.
                </p>
                {fields.map((f) => (
                    <div key={f.name}>
                        <Field field={{ ...f,
                               type: f.type === 'json' ? 'textarea' : f.type === 'toggle' ? 'checkbox' : f.type,
                               rows: f.type === 'json' ? 10 : f.rows,
                               preview: f.type === 'image' ? values[f.name] : null,
                               help: f.help || (f.type === 'toggle' ? 'Untick to hide this on the live page.' : stored[f.name] == null ? 'Default value shown.' : 'Custom value saved.') }}
                           value={form.data[f.name]}
                           error={form.errors[f.name]}
                           onChange={(k, v) => form.setData(k, v)} />
                        {page.key === 'about' && f.name === 'journey_partners' && (
                            <JourneyPartnerLogoFields partners={journeyPartners} form={form} />
                        )}
                        {TRANSLATABLE.includes(f.type) && (
                            <div className="mt-2 grid gap-3 rounded-xl border border-ink-100 bg-ink-50/50 p-3 sm:grid-cols-2">
                                {LOCALES.map(([locale, tag]) => (
                                    <Field key={locale}
                                           field={{
                                               name: `i18n.${f.name}.${locale}`,
                                               label: `${f.label} (${tag})`,
                                               type: f.type === 'richtext' ? 'richtext' : f.type,
                                               rows: f.type === 'textarea' ? Math.min(f.rows ?? 4, 4) : f.rows,
                                           }}
                                           value={form.data.i18n?.[f.name]?.[locale] ?? ''}
                                           error={form.errors[`i18n.${f.name}.${locale}`]}
                                           onChange={(_, v) => form.setData(`i18n.${f.name}.${locale}`, v)} />
                                ))}
                            </div>
                        )}
                    </div>
                ))}
                <div className="flex items-center gap-3 border-t border-ink-100 pt-5">
                    <button type="submit" disabled={form.processing}
                            className="inline-flex items-center gap-2 rounded-lg bg-gradient-to-b from-brand-500 via-brand-600 to-brand-700 px-5 py-2.5 text-sm font-bold text-white shadow-[inset_0_1px_0_rgba(255,255,255,.28),0_8px_18px_-8px_rgba(28,138,42,.5)] hover:from-brand-400 hover:via-brand-500 hover:to-brand-600 disabled:opacity-60">
                        {form.processing ? <FontAwesomeIcon style={{ fontSize: 15 }} icon={faSpinner} className="animate-spin" aria-hidden /> : <FontAwesomeIcon style={{ fontSize: 15 }} icon={faFloppyDisk} aria-hidden />}
                        {form.processing ? 'Saving…' : 'Save page content'}
                    </button>
                    <Link href="/admin/pages" className="text-sm font-bold text-ink-500 hover:text-ink-800">Back to pages</Link>
                </div>
            </form>
        </AdminLayout>
    );
}
