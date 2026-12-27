import FontAwesomeIcon from '../../../Components/FontAwesomeIcon';
import { faFloppyDisk } from '@fortawesome/free-solid-svg-icons/faFloppyDisk';
import { faSpinner } from '@fortawesome/free-solid-svg-icons/faSpinner';
import { Link, useForm } from '@inertiajs/react';

import Field from '../../../Components/Admin/Field';
import TranslationFields from '../../../Components/Admin/TranslationFields';
import AdminLayout from '../../../Layouts/AdminLayout';

export default function CategoryForm({ category }) {
    const form = useForm({
        name: category.name,
        icon: category.icon || '',
        intro: category.intro || '',
        description: category.description || '',
        content: category.content || '',
        image: null,
        meta_title: category.meta_title || '',
        meta_description: category.meta_description || '',
        focus_keyword: category.focus_keyword || '',
        long_tail_keywords: category.long_tail_keywords || '',
        secondary_keywords: category.secondary_keywords || '',
        sort_order: category.sort_order ?? 0,
        i18n: category.i18n ?? {},
        _method: 'PUT',
    });

    const set = (k, v) => form.setData(k, v);
    // forceFormData for the image upload; _method handles PUT spoofing.
    const submit = (e) => { e.preventDefault(); form.post(`/admin/categories/${category.slug}`, { forceFormData: true }); };

    return (
        <AdminLayout title={`Edit category: ${category.name}`}>
            <form onSubmit={submit} className="max-w-2xl space-y-6">
                <section className="space-y-5 rounded-2xl border border-ink-200 bg-white p-6 sm:p-8">
                    <div className="flex items-center justify-between">
                        <h2 className="text-sm font-bold uppercase tracking-wider text-ink-500">Content</h2>
                        <code className="rounded bg-ink-50 px-2 py-0.5 text-xs text-ink-500">/product/{category.slug}</code>
                    </div>
                    <Field field={{ name: 'name', label: 'Name', required: true }} value={form.data.name} error={form.errors.name} onChange={set} />
                    <Field field={{ name: 'icon', label: 'Icon', help: 'Icon key from the category map (e.g. droplets, pill, syringe)' }} value={form.data.icon} error={form.errors.icon} onChange={set} />
                    <Field field={{ name: 'intro', label: 'Intro', type: 'textarea', rows: 2, help: 'One or two sentences. Hero lead on the category page and the card text on Home / Products.' }} value={form.data.intro} error={form.errors.intro} onChange={set} />
                    <Field field={{ name: 'image', label: 'Category image', type: 'image', preview: category.image, help: 'Optional. Shown on the category page. JPEG, PNG or WebP up to 20 MB.' }} value={form.data.image} error={form.errors.image} onChange={set} />
                    <Field field={{ name: 'content', label: 'Category page content', type: 'richtext', placeholder: 'What this range is, who it serves, how it is manufactured and registered…', help: 'The main body of the category landing page. Headings, lists, bold and links are supported. Aim for 300+ words for SEO.' }} value={form.data.content} error={form.errors.content} onChange={set} />
                    <Field field={{ name: 'description', label: 'Fallback description (plain text)', type: 'textarea', rows: 4, help: 'Used only when the page content above is empty.' }} value={form.data.description} error={form.errors.description} onChange={set} />
                    <Field field={{ name: 'sort_order', label: 'Sort order', type: 'number' }} value={form.data.sort_order} error={form.errors.sort_order} onChange={set} />
                </section>

                <section className="space-y-5 rounded-2xl border border-ink-200 bg-white p-6 sm:p-8">
                    <h2 className="text-sm font-bold uppercase tracking-wider text-ink-500">SEO</h2>
                    <Field field={{ name: 'meta_title', label: 'Meta title', help: `${(form.data.meta_title || '').length}/45 (renders with " | Nymak Pharma")` }} value={form.data.meta_title} error={form.errors.meta_title} onChange={set} />
                    <Field field={{ name: 'meta_description', label: 'Meta description', type: 'textarea', rows: 2, help: `${(form.data.meta_description || '').length}/160` }} value={form.data.meta_description} error={form.errors.meta_description} onChange={set} />
                    <Field field={{ name: 'focus_keyword', label: 'Focus keyword', help: 'The single keyword this page targets. Keep it in the meta title, H1 and opening copy.' }} value={form.data.focus_keyword} error={form.errors.focus_keyword} onChange={set} />
                    <Field field={{ name: 'long_tail_keywords', label: 'Long-tail keywords', type: 'textarea', rows: 2, help: '2-4 phrases, separated by semicolons.' }} value={form.data.long_tail_keywords} error={form.errors.long_tail_keywords} onChange={set} />
                    <Field field={{ name: 'secondary_keywords', label: 'Secondary keywords', type: 'textarea', rows: 2, help: '2-4 phrases, separated by semicolons.' }} value={form.data.secondary_keywords} error={form.errors.secondary_keywords} onChange={set} />
                </section>

                <TranslationFields form={form} fields={[
                    { name: 'name', label: 'Name' },
                    { name: 'intro', label: 'Intro', type: 'textarea', rows: 2 },
                    { name: 'description', label: 'Fallback description (plain text)', type: 'textarea', rows: 4 },
                    { name: 'content', label: 'Category page content', type: 'richtext' },
                    { name: 'meta_title', label: 'Meta title' },
                    { name: 'meta_description', label: 'Meta description', type: 'textarea', rows: 2 },
                ]} />

                <div className="flex items-center gap-3">
                    <button type="submit" disabled={form.processing}
                            className="inline-flex items-center gap-2 rounded-lg bg-gradient-to-b from-brand-500 via-brand-600 to-brand-700 px-5 py-2.5 text-sm font-bold text-white shadow-[inset_0_1px_0_rgba(255,255,255,.28),0_8px_18px_-8px_rgba(28,138,42,.5)] hover:from-brand-400 hover:via-brand-500 hover:to-brand-600 disabled:opacity-60">
                        {form.processing ? <FontAwesomeIcon style={{ fontSize: 15 }} icon={faSpinner} className="animate-spin" aria-hidden /> : <FontAwesomeIcon style={{ fontSize: 15 }} icon={faFloppyDisk} aria-hidden />}
                        {form.processing ? 'Saving…' : 'Save changes'}
                    </button>
                    <Link href="/admin/categories" className="text-sm font-bold text-ink-500 hover:text-ink-800">Cancel</Link>
                </div>
            </form>
        </AdminLayout>
    );
}
