import { Head } from '@inertiajs/react';
import Navbar from '@/Components/Navbar';
import Footer from '@/Components/Footer';

// Plantilla de documentos legales: índice fijo + secciones numeradas
export function LegalDocument({ title, eyebrow = 'Hikari Candles & Co.', intro, version, sections, children }) {
    return (
        <div className="flex min-h-screen flex-col bg-[#fcfcfc]">
            <Head title={`${title} - Hikari`} />
            <Navbar />

            <main className="flex-grow">
                <div className="mx-auto max-w-6xl px-6 py-16 lg:grid lg:grid-cols-[220px_1fr] lg:gap-16">
                    <nav aria-label="Secciones" className="hidden lg:block">
                        <ol className="sticky top-28 space-y-2 text-sm">
                            {sections.map(([id, label], i) => (
                                <li key={id}>
                                    <a href={`#${id}`} className="flex gap-3 text-neutral-500 transition-colors hover:text-neutral-900">
                                        <span className="w-5 tabular-nums text-neutral-400">{i + 1}.</span>{label}
                                    </a>
                                </li>
                            ))}
                        </ol>
                    </nav>

                    <article className="max-w-3xl space-y-10">
                        <header className="space-y-4 pb-2">
                            <p className="text-sm uppercase tracking-[0.2em] text-neutral-500">{eyebrow}</p>
                            <h1 className="text-4xl font-light tracking-tight text-neutral-900 text-balance md:text-5xl">{title}</h1>
                            {intro && <p className="text-lg text-neutral-600 text-pretty">{intro}</p>}
                            <p className="text-sm text-neutral-500">Última actualización: <time dateTime={version}>{version}</time></p>
                        </header>

                        {children}
                    </article>
                </div>
            </main>

            <Footer />
        </div>
    );
}

export function LegalSection({ id, n, title, children }) {
    return (
        <section id={id} className="scroll-mt-28 border-t border-neutral-200 pt-10">
            <div className="flex items-baseline gap-4">
                <span className="w-8 shrink-0 text-sm font-semibold tabular-nums text-orange-600">{String(n).padStart(2, '0')}</span>
                <h2 className="text-2xl font-semibold tracking-tight text-neutral-900 text-balance">{title}</h2>
            </div>
            <div className="mt-5 space-y-4 pl-12 text-[17px] leading-relaxed text-neutral-700 text-pretty [&_li]:pl-1 [&_strong]:text-neutral-900 [&_ul]:list-disc [&_ul]:space-y-2 [&_ul]:pl-5 [&_ul]:marker:text-neutral-400">
                {children}
            </div>
        </section>
    );
}

// Dato que falta capturar en el .env
export const pending = (value, label) =>
    value || <mark className="rounded bg-amber-100 px-1 text-amber-900">[{label} pendiente]</mark>;

export function MailLink({ email }) {
    return email
        ? <a href={`mailto:${email}`} className="font-semibold text-neutral-900 underline underline-offset-4 hover:text-orange-600">{email}</a>
        : pending(null, 'correo de contacto');
}
