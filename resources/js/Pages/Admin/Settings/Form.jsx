import FontAwesomeIcon from '../../../Components/FontAwesomeIcon';
import { faFloppyDisk } from '@fortawesome/free-solid-svg-icons/faFloppyDisk';
import { faSpinner } from '@fortawesome/free-solid-svg-icons/faSpinner';
import { useForm } from '@inertiajs/react';
import { Fragment } from 'react';

import Field, { inputCls } from '../../../Components/Admin/Field';
import AdminLayout from '../../../Layouts/AdminLayout';

function OfficeLogoFields({ offices, form }) {
    const setAt = (key, index, value) => {
        const values = [...(form.data[key] || [])];
        values[index] = value;
        form.setData(key, values);
    };

    const selectFile = (index, file) => {
        setAt('office_logos', index, file);
        if (file) {
            setAt('remove_office_logos', index, false);
        }
    };

    return (
        <section className="rounded-xl border border-ink-200 bg-ink-50/60 p-4" aria-labelledby="office-logos-heading">
            <h2 id="office-logos-heading" className="text-xs font-bold uppercase tracking-wider text-ink-600">Office logos</h2>
            <p className="mt-1 text-xs text-ink-500">
                Optional logos shown with offices on Contact and Global Presence. Upload a replacement or remove the current logo, then save settings.
            </p>
            <div className="mt-4 space-y-3">
                {offices.map((office, index) => {
                    const selected = form.data.office_logos?.[index];
                    const error = form.errors[`office_logos.${index}`];

                    return (
                        <div key={`${office.name}-${index}`} className="rounded-lg border border-ink-200 bg-white p-3">
                            <div className="flex flex-col gap-3 sm:flex-row sm:items-center">
                                <div className="flex min-w-0 flex-1 items-center gap-3">
                                    <span className="flex h-12 w-24 shrink-0 items-center justify-center rounded-lg border border-ink-100 bg-white p-1.5">
                                        {office.image ? (
                                            <img src={`/${office.image}`} alt={`${office.name} logo`} className="max-h-10 max-w-full object-contain" />
                                        ) : (
                                            <span className="text-[0.65rem] font-bold uppercase tracking-wider text-ink-300">No logo</span>
                                        )}
                                    </span>
                                    <div className="min-w-0">
                                        <p className="truncate text-sm font-semibold text-ink-900">{office.name}</p>
                                        <p className="text-xs text-ink-500">{[office.city, office.country_code].filter(Boolean).join(' · ')}</p>
                                    </div>
                                </div>
                                <div className="sm:w-64">
                                    <label htmlFor={`office-logo-${index}`} className="sr-only">Upload {office.name} logo</label>
                                    <input id={`office-logo-${index}`} type="file" accept="image/jpeg,image/png,image/webp"
                                           onChange={(e) => selectFile(index, e.target.files[0] || null)}
                                           className={`${inputCls} text-xs file:mr-3 file:rounded-md file:border-0 file:bg-brand-50 file:px-3 file:py-1.5 file:text-xs file:font-bold file:text-brand-800`} />
                                </div>
                            </div>
                            <div className="mt-2 flex flex-wrap items-center gap-x-4 gap-y-1">
                                {selected && <p className="text-xs font-semibold text-brand-700">Selected: {selected.name}</p>}
                                {office.image && (
                                    <label className="flex items-center gap-2 text-xs font-semibold text-ink-600">
                                        <input type="checkbox" checked={!!form.data.remove_office_logos?.[index]}
                                               onChange={(e) => setAt('remove_office_logos', index, e.target.checked)}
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
        </section>
    );
}

/**
 * Site-wide company facts - feeds header/footer NAP, Contact page,
 * Organization schema and llms.txt. Blank fields restore config defaults.
 */
export default function SettingsForm({ fields, offices = [] }) {
    const initial = {
        ...Object.fromEntries(fields.map((f) => [
            f.name,
            (f.type === 'image' || f.type === 'file') ? null : f.value ?? '',
        ])),
        office_logos: offices.map(() => null),
        remove_office_logos: offices.map(() => false),
        office_logo_names: offices.map((office) => office.name || ''),
        _method: 'PUT',
    };
    const form = useForm(initial);

    const submit = (e) => {
        e.preventDefault();
        form.post('/admin/settings', { forceFormData: true });
    };

    return (
        <AdminLayout title="Site settings">
            <form onSubmit={submit} className="max-w-2xl space-y-5 rounded-2xl border border-ink-200 bg-white p-6 sm:p-8">
                <p className="text-xs text-ink-500">
                    These values appear across the whole site: contact page, footer, structured
                    data and llms.txt. Keep them consistent with official company records.
                </p>
                {fields.map((f) => (
                    <Fragment key={f.name}>
                        <Field field={{ ...f, preview: (f.type === 'image' || f.type === 'file') ? f.value : null }}
                               value={form.data[f.name]}
                               error={form.errors[f.name]}
                               onChange={(k, v) => form.setData(k, v)} />
                        {f.name === 'offices' && offices.length > 0 && <OfficeLogoFields offices={offices} form={form} />}
                    </Fragment>
                ))}
                <div className="flex items-center gap-3 border-t border-ink-100 pt-5">
                    <button type="submit" disabled={form.processing}
                            className="inline-flex items-center gap-2 rounded-lg bg-gradient-to-b from-brand-500 via-brand-600 to-brand-700 px-5 py-2.5 text-sm font-bold text-white shadow-[inset_0_1px_0_rgba(255,255,255,.28),0_8px_18px_-8px_rgba(28,138,42,.5)] hover:from-brand-400 hover:via-brand-500 hover:to-brand-600 disabled:opacity-60">
                        {form.processing ? <FontAwesomeIcon style={{ fontSize: 15 }} icon={faSpinner} className="animate-spin" aria-hidden /> : <FontAwesomeIcon style={{ fontSize: 15 }} icon={faFloppyDisk} aria-hidden />}
                        {form.processing ? 'Saving…' : 'Save settings'}
                    </button>
                </div>
            </form>
        </AdminLayout>
    );
}
