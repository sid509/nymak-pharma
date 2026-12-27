import FontAwesomeIcon from '../../../Components/FontAwesomeIcon';
import { faFloppyDisk } from '@fortawesome/free-solid-svg-icons/faFloppyDisk';
import { faSpinner } from '@fortawesome/free-solid-svg-icons/faSpinner';
import { Link, useForm } from '@inertiajs/react';

import Field, { inputCls } from '../../../Components/Admin/Field';
import TranslationFields from '../../../Components/Admin/TranslationFields';
import AdminLayout from '../../../Layouts/AdminLayout';

export default function PostForm({ post = null }) {
    const isEdit = !!post;
    const form = useForm({
        title: post?.title || '',
        slug: post?.slug || '',
        category: post?.category || '',
        excerpt: post?.excerpt || '',
        body: post?.body || '',
        cover_image: null,
        linkedin_url: post?.linkedin_url || '',
        medium_url: post?.medium_url || '',
        published_at: post?.published_at ? post.published_at.slice(0, 16) : '',
        meta_title: post?.meta_title || '',
        meta_description: post?.meta_description || '',
        i18n: post?.i18n ?? {},
        _method: isEdit ? 'PUT' : 'POST',
    });

    const set = (k, v) => form.setData(k, v);
    const submit = (e) => {
        e.preventDefault();
        form.post(isEdit ? `/admin/posts/${post.slug}` : '/admin/posts', { forceFormData: true });
    };

    return (
        <AdminLayout title={isEdit ? `Edit: ${post.title}` : 'New article'}>
            <form onSubmit={submit} className="max-w-3xl space-y-6">
                <section className="space-y-5 rounded-2xl border border-ink-200 bg-white p-6 sm:p-8">
                    <h2 className="text-sm font-bold uppercase tracking-wider text-ink-500">Article</h2>
                    <div className="grid gap-5 sm:grid-cols-2">
                        <Field field={{ name: 'title', label: 'Title', required: true }} value={form.data.title} error={form.errors.title} onChange={set} />
                        <Field field={{ name: 'slug', label: 'URL slug', help: 'Auto-generated from the title if blank.' }} value={form.data.slug} error={form.errors.slug} onChange={set} />
                    </div>
                    <div className="grid gap-5 sm:grid-cols-2">
                        <Field field={{ name: 'category', label: 'Category', help: 'e.g. Quality, Export, Products' }} value={form.data.category} error={form.errors.category} onChange={set} />
                        <Field field={{ name: 'published_at', label: 'Publish at', type: 'datetime-local', help: 'Blank = draft (not publicly visible).' }} value={form.data.published_at} error={form.errors.published_at} onChange={set} />
                    </div>
                    <Field field={{ name: 'excerpt', label: 'Excerpt', type: 'textarea', rows: 2, help: 'Card + meta fallback.' }} value={form.data.excerpt} error={form.errors.excerpt} onChange={set} />
                    <Field field={{ name: 'body', label: 'Body', type: 'textarea', rows: 14, help: 'Markdown: ## headings, - lists, **bold**, [links](url).' }} value={form.data.body} error={form.errors.body} onChange={set} />

                    {post?.cover_image && (
                        <div className="flex items-center gap-3">
                            <img src={`/${post.cover_image}`} alt={`${post.title || 'Post'} cover image`} className="h-14 w-24 rounded-lg border border-ink-100 object-cover" />
                            <p className="text-xs text-ink-500">Current cover. Upload to replace.</p>
                        </div>
                    )}
                    <div>
                        <label htmlFor="f-cover" className="mb-1.5 block text-xs font-bold uppercase tracking-wider text-ink-600">Cover image</label>
                        <input id="f-cover" type="file" accept="image/jpeg,image/png,image/webp"
                               onChange={(e) => set('cover_image', e.target.files[0] || null)}
                               className={`${inputCls} file:mr-3 file:rounded-md file:border-0 file:bg-brand-50 file:px-3 file:py-1.5 file:text-xs file:font-bold file:text-ink-800`} />
                        <p className="mt-1.5 text-xs text-ink-500">Used for cards, OG share image and Article schema. JPEG/PNG/WebP up to 20 MB.</p>
                        {form.errors.cover_image && <p className="mt-1.5 text-xs font-semibold text-red-600" role="alert">{form.errors.cover_image}</p>}
                    </div>
                </section>

                <section className="space-y-5 rounded-2xl border border-ink-200 bg-white p-6 sm:p-8">
                    <div>
                        <h2 className="text-sm font-bold uppercase tracking-wider text-ink-500">Distribution</h2>
                        <p className="mt-1 text-xs text-ink-500">Paste the published LinkedIn or Medium article URL after syndicating this post. Public article pages link to any URLs present.</p>
                    </div>
                    <div className="grid gap-5 sm:grid-cols-2">
                        <Field field={{ name: 'linkedin_url', label: 'LinkedIn article URL', help: 'Optional. Must be a full URL.' }} value={form.data.linkedin_url} error={form.errors.linkedin_url} onChange={set} />
                        <Field field={{ name: 'medium_url', label: 'Medium article URL', help: 'Optional. Must be a full URL.' }} value={form.data.medium_url} error={form.errors.medium_url} onChange={set} />
                    </div>
                </section>

                <section className="space-y-5 rounded-2xl border border-ink-200 bg-white p-6 sm:p-8">
                    <h2 className="text-sm font-bold uppercase tracking-wider text-ink-500">SEO</h2>
                    <Field field={{ name: 'meta_title', label: 'Meta title', help: `${(form.data.meta_title || '').length}/70, blank derives from title.` }} value={form.data.meta_title} error={form.errors.meta_title} onChange={set} />
                    <Field field={{ name: 'meta_description', label: 'Meta description', type: 'textarea', rows: 2, help: `${(form.data.meta_description || '').length}/200` }} value={form.data.meta_description} error={form.errors.meta_description} onChange={set} />
                </section>

                <TranslationFields form={form} fields={[
                    { name: 'title', label: 'Title' },
                    { name: 'category', label: 'Category' },
                    { name: 'excerpt', label: 'Excerpt', type: 'textarea', rows: 2 },
                    { name: 'body', label: 'Body', type: 'textarea', rows: 10 },
                    { name: 'meta_title', label: 'Meta title' },
                    { name: 'meta_description', label: 'Meta description', type: 'textarea', rows: 2 },
                ]} />

                <div className="flex items-center gap-3">
                    <button type="submit" disabled={form.processing}
                            className="inline-flex items-center gap-2 rounded-lg bg-gradient-to-b from-brand-500 via-brand-600 to-brand-700 px-5 py-2.5 text-sm font-bold text-white shadow-[inset_0_1px_0_rgba(255,255,255,.28),0_8px_18px_-8px_rgba(28,138,42,.5)] hover:from-brand-400 hover:via-brand-500 hover:to-brand-600 disabled:opacity-60">
                        {form.processing ? <FontAwesomeIcon style={{ fontSize: 15 }} icon={faSpinner} className="animate-spin" aria-hidden /> : <FontAwesomeIcon style={{ fontSize: 15 }} icon={faFloppyDisk} aria-hidden />}
                        {form.processing ? 'Saving…' : isEdit ? 'Save changes' : 'Create article'}
                    </button>
                    <Link href="/admin/posts" className="text-sm font-bold text-ink-500 hover:text-ink-800">Cancel</Link>
                </div>
            </form>
        </AdminLayout>
    );
}
