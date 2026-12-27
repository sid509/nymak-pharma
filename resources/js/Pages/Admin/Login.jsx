import FontAwesomeIcon from '../../Components/FontAwesomeIcon';
import { faRightToBracket } from '@fortawesome/free-solid-svg-icons/faRightToBracket';
import { faSpinner } from '@fortawesome/free-solid-svg-icons/faSpinner';
import { useForm } from '@inertiajs/react';

import Logo from '../../Components/Logo';

export default function AdminLogin() {
    const form = useForm({ email: '', password: '', remember: true });

    function submit(e) {
        e.preventDefault();
        form.post('/admin/login');
    }

    const inputCls = 'w-full rounded-lg border border-ink-200 px-3.5 py-2.5 text-sm focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-100';

    return (
        <div className="flex min-h-screen items-center justify-center bg-ink-50 px-4">
            <div className="w-full max-w-sm">
                <div className="mb-6 flex justify-center"><Logo /></div>
                <form onSubmit={submit} className="rounded-2xl border border-ink-100 bg-white p-7 shadow-card">
                    <h1 className="text-lg font-bold text-ink-900">Admin sign in</h1>
                    <p className="mt-1 text-sm text-ink-500">Nymak Pharma administration.</p>

                    <div className="mt-6 space-y-4">
                        <div>
                            <label htmlFor="email" className="mb-1.5 block text-xs font-bold uppercase tracking-wider text-ink-700">Email</label>
                            <input id="email" type="email" required autoComplete="email" autoFocus
                                   value={form.data.email} onChange={(e) => form.setData('email', e.target.value)}
                                   className={inputCls} />
                            {form.errors.email && <p className="mt-1 text-xs font-semibold text-red-600" role="alert">{form.errors.email}</p>}
                        </div>
                        <div>
                            <label htmlFor="password" className="mb-1.5 block text-xs font-bold uppercase tracking-wider text-ink-700">Password</label>
                            <input id="password" type="password" required autoComplete="current-password"
                                   value={form.data.password} onChange={(e) => form.setData('password', e.target.value)}
                                   className={inputCls} />
                            {form.errors.password && <p className="mt-1 text-xs font-semibold text-red-600" role="alert">{form.errors.password}</p>}
                        </div>
                        <button type="submit" disabled={form.processing}
                                className="flex w-full items-center justify-center gap-2 rounded-lg bg-gradient-to-b from-brand-500 via-brand-600 to-brand-700 px-4 py-2.5 text-sm font-bold text-white shadow-[inset_0_1px_0_rgba(255,255,255,.28),0_8px_18px_-8px_rgba(28,138,42,.5)] hover:from-brand-400 hover:via-brand-500 hover:to-brand-600 disabled:opacity-60">
                            {form.processing ? <FontAwesomeIcon style={{ fontSize: 16 }} icon={faSpinner} className="animate-spin" /> : <FontAwesomeIcon style={{ fontSize: 16 }} icon={faRightToBracket} />}
                            Sign in
                        </button>
                    </div>
                </form>
                <p className="mt-6 flex items-center justify-center gap-1.5 text-xs font-semibold text-ink-500">
                    Crafted by
                    <a href="https://hitee.ai" target="_blank" rel="noopener noreferrer"
                       className="inline-flex items-center transition-opacity hover:opacity-80">
                        <img src="/images/brand/hitee-logo.png" alt="hitee.ai" width="61" height="16"
                             className="h-4 w-auto" />
                    </a>
                </p>
            </div>
        </div>
    );
}
