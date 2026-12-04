import React, { useEffect, useState } from 'react';
import { Head, Link, useForm, usePage } from '@inertiajs/react';
import Navbar from '@/Components/Navbar';
import Footer from '@/Components/Footer';
import InputError from '@/Components/InputError';
import PrivacyNotice from '@/Components/PrivacyNotice';
import { useCart } from '@/Hooks/useCart';
import { getPreferredBranch, isInStockAt, NOT_IN_BRANCH_NOTICE, setPreferredBranch } from '@/Hooks/preferredBranch';

const inputClass = 'w-full border border-gray-200 rounded-xl p-3 focus:border-neutral-900 focus:ring-neutral-900';

function Field({ label, error, children }) {
    return (
        <label className="block">
            <span className="block text-sm font-bold mb-1 text-neutral-800">{label}</span>
            {children}
            <InputError message={error} className="mt-1" />
        </label>
    );
}

const money = (cents) => `$${(cents / 100).toLocaleString('es-MX', { minimumFractionDigits: 2, maximumFractionDigits: 2 })}`;

// Igual que DeliveryMethod::quotedLater: nacional sin tarifa se cotiza después
const quotedLater = (method, rates) => method === 'nacional' && !(rates.nacional > 0);

// Igual que DeliveryMethod::shippingCents: null = se cotiza por WhatsApp
function shippingFor(method, subtotalCents, rates, freeFrom) {
    if (method === 'recoger' || quotedLater(method, rates)) return 0;
    if (freeFrom > 0 && subtotalCents >= freeFrom) return 0;
    return rates[method] > 0 ? rates[method] : null;
}

// Igual que DeliveryMethod::isLocalPostalCode
function isLocalPostalCode(cp, ranges) {
    const n = Number(cp);
    return ranges.split(',').some((range) => {
        const [from, to = from] = range.trim().split('-').map(Number);
        return n >= from && n <= to;
    });
}

// Local sugerido por C.P.: mismo estado (27 Coahuila, 35 Durango) y el C.P. más parecido
function suggestBranch(cp, branches) {
    if (!/^\d{5}$/.test(cp)) return null;
    const near = branches
        .filter((b) => /^\d{5}$/.test(b.postal_code ?? '') && b.postal_code.slice(0, 2) === cp.slice(0, 2))
        .sort((a, b) => Math.abs(a.postal_code - cp) - Math.abs(b.postal_code - cp));
    return near[0]?.id ?? null;
}

export default function Checkout({ auth, shippingRates, freeShippingFromCents, localPostalCodes, branches, onlinePaymentsEnabled, inStock = [], stockedProductIds = [] }) {
    const { whatsapp } = usePage().props;
    const { cart, cartTotal } = useCart();

    const { data, setData, post, processing, errors, transform } = useForm({
        name: '',
        email: '',
        phone: '',
        delivery: 'recoger',
        pickup_branch_id: branches.length === 1 ? branches[0].id : '',
        shipping_address: '',
        shipping_city: '',
        shipping_state: '',
        shipping_postal_code: '',
        required_date: '',
        notes: '',
        privacy_accepted: false,
    });

    // Local elegido en el catálogo o en el producto
    useEffect(() => {
        const saved = getPreferredBranch();
        if (!data.pickup_branch_id && branches.some((branch) => branch.id === saved)) setData('pickup_branch_id', saved);
    }, []);

    const pickBranch = (id) => {
        setData('pickup_branch_id', id);
        setPreferredBranch(id);
    };

    // Velas con inventario que no están en el local elegido (bajo pedido no cuenta)
    const pickupId = Number(data.pickup_branch_id) || null;
    const missingAtBranch = data.delivery === 'recoger' && pickupId
        ? cart.filter((item) => stockedProductIds.includes(item.id)
            && !isInStockAt(inStock, pickupId, item.selectedScent, item.selectedOption ?? '', item.id))
        : [];

    // Solo para sugerir local; no se envía
    const [nearCp, setNearCp] = useState('');
    const suggestedBranch = branches.length > 1 ? suggestBranch(nearCp || data.shipping_postal_code, branches) : null;

    const subtotalCents = Math.round(cartTotal * 100);
    const quote = (method) => shippingFor(method, subtotalCents, shippingRates, freeShippingFromCents);
    // Domicilio con CP fuera de La Laguna: el servidor lo toma como nacional
    const outOfArea = data.delivery === 'domicilio' && /^\d{5}$/.test(data.shipping_postal_code) && !isLocalPostalCode(data.shipping_postal_code, localPostalCodes);
    const effective = outOfArea ? 'nacional' : data.delivery;
    const quoted = quotedLater(effective, shippingRates);
    const shippingCents = quote(effective) ?? 0;
    const shipping = shippingCents / 100;
    const national = data.delivery === 'nacional';
    const needsAddress = data.delivery !== 'recoger';
    const missingForFree = freeShippingFromCents > 0 ? freeShippingFromCents - subtotalCents : 0;

    const deliveryOptions = [
        ['recoger', 'Recoger en local', 'Sin costo'],
        ['domicilio', 'Domicilio en La Laguna', 'Torreón, Gómez Palacio y Lerdo'],
        ['nacional', 'Envío nacional', 'Resto del país'],
    ];

    const hintFor = (method, fallback) => {
        const cents = quote(method);
        if (cents === null) return 'Se cotiza por WhatsApp';
        if (quotedLater(method, shippingRates)) return `${fallback} · te cotizamos el envío`;
        if (cents === 0 && method !== 'recoger') return 'Envío gratis';
        return method === 'recoger' ? fallback : `${fallback} · ${money(cents)}`;
    };

    // El servidor recalcula precios; aquí solo va qué y cuánto
    transform((form) => ({
        ...form,
        items: cart.map((item) => ({
            product_id: item.id,
            scent: item.selectedScent,
            size: item.selectedSize ?? null,
            option: item.selectedOption ?? null,
            quantity: item.quantity,
        })),
    }));

    const submit = (e) => {
        e.preventDefault();
        post(route('checkout.store'));
    };

    // Errores de partidas del carrito
    const itemErrors = Object.entries(errors)
        .filter(([key]) => key.startsWith('items'))
        .map(([, message]) => message);

    return (
        <div className="flex flex-col min-h-screen bg-neutral-50">
            <Head title="Pagar pedido - Hikari" />
            <Navbar auth={auth} />

            <main className="flex-grow">
                <div className="max-w-5xl mx-auto px-4 sm:px-6 py-12">
                    <h1 className="text-3xl font-bold mb-8 text-neutral-800">Datos de tu pedido</h1>

                    {cart.length === 0 ? (
                        <div className="text-center py-20 bg-white rounded-3xl shadow-sm border border-gray-100">
                            <p className="text-gray-500 text-lg mb-4">Tu carrito está vacío.</p>
                            <Link href={route('velas')} className="text-orange-600 font-bold hover:underline">Ver catálogo</Link>
                        </div>
                    ) : (
                        <form onSubmit={submit} className="grid gap-6 lg:grid-cols-3">
                            <div className="lg:col-span-2 space-y-6">
                                <section className="bg-white p-6 rounded-3xl shadow-sm border border-gray-100 space-y-4">
                                    <h2 className="font-bold text-lg">Contacto</h2>
                                    <Field label="Nombre completo" error={errors.name}>
                                        <input className={inputClass} value={data.name} onChange={(e) => setData('name', e.target.value)} autoComplete="name" required />
                                    </Field>
                                    <div className="grid gap-4 sm:grid-cols-2">
                                        <Field label="Correo" error={errors.email}>
                                            <input type="email" className={inputClass} value={data.email} onChange={(e) => setData('email', e.target.value)} autoComplete="email" required />
                                        </Field>
                                        <Field label="Teléfono / WhatsApp" error={errors.phone}>
                                            <input type="tel" className={inputClass} value={data.phone} onChange={(e) => setData('phone', e.target.value)} autoComplete="tel" required />
                                        </Field>
                                    </div>
                                </section>

                                <section className="bg-white p-6 rounded-3xl shadow-sm border border-gray-100 space-y-4">
                                    <h2 className="font-bold text-lg">Entrega</h2>
                                    <div className="grid gap-3 sm:grid-cols-3">
                                        {deliveryOptions.map(([value, title, fallback]) => {
                                            const enabled = quote(value) !== null;
                                            return (
                                                <label key={value} className={`rounded-2xl border p-4 ${enabled ? 'cursor-pointer' : 'cursor-not-allowed opacity-60'} ${data.delivery === value ? 'border-neutral-900 bg-neutral-50' : 'border-gray-200'}`}>
                                                    <input type="radio" name="delivery" value={value} checked={data.delivery === value} disabled={!enabled} onChange={() => setData('delivery', value)} className="mr-2" />
                                                    <span className="font-bold">{title}</span>
                                                    <span className="block text-xs text-gray-500 mt-1 ml-6">{hintFor(value, fallback)}</span>
                                                </label>
                                            );
                                        })}
                                    </div>
                                    <InputError message={errors.delivery} />

                                    {missingForFree > 0 && (
                                        <p className="text-sm text-gray-600">Te faltan <strong>{money(missingForFree)}</strong> para envío gratis.</p>
                                    )}

                                    {whatsapp && (quote('domicilio') === null || quote('nacional') === null) && (
                                        <p className="text-sm text-gray-600">
                                            ¿Prefieres que te lo llevemos?{' '}
                                            <a href={`${whatsapp.url}?text=${encodeURIComponent('Hola, quiero cotizar el envío de mi pedido')}`} target="_blank" rel="noopener noreferrer" className="font-semibold underline underline-offset-2 hover:text-green-700">
                                                Cotiza el envío por WhatsApp
                                            </a>.
                                        </p>
                                    )}

                                    {data.delivery === 'recoger' && (
                                        <fieldset className="space-y-2">
                                            <legend className="text-sm font-bold mb-1 text-neutral-800">¿En qué local lo recoges?</legend>
                                            {branches.length > 1 && (
                                                <label className="flex flex-wrap items-center gap-2 text-sm text-gray-600 pb-1">
                                                    <span>Tu código postal (opcional) para sugerirte el más cercano:</span>
                                                    <input className="w-24 border border-gray-200 rounded-lg px-2 py-1 focus:border-neutral-900 focus:ring-neutral-900" inputMode="numeric" maxLength={5} placeholder="27000" value={nearCp} onChange={(e) => setNearCp(e.target.value.replace(/\D/g, ''))} autoComplete="postal-code" />
                                                </label>
                                            )}
                                            {branches.map((branch) => (
                                                <label key={branch.id} className={`flex gap-3 rounded-2xl border p-4 cursor-pointer ${Number(data.pickup_branch_id) === branch.id ? 'border-neutral-900 bg-neutral-50' : 'border-gray-200'}`}>
                                                    <input type="radio" name="pickup_branch_id" value={branch.id} checked={Number(data.pickup_branch_id) === branch.id} onChange={() => pickBranch(branch.id)} className="mt-1" />
                                                    <span className="text-sm">
                                                        <span className="font-bold block">
                                                            {branch.name}{branch.host_business ? ` · ${branch.host_business}` : ''}
                                                            {suggestedBranch === branch.id && (
                                                                <span className="ml-2 inline-block rounded-full bg-orange-100 px-2 py-0.5 text-xs font-semibold text-orange-700">Sugerido por tu C.P.</span>
                                                            )}
                                                        </span>
                                                        <span className="text-gray-500 block">{branch.address}</span>
                                                        {branch.hours?.length > 0 && (
                                                            <span className="text-gray-400 block text-xs mt-1">{branch.hours.map((row) => `${row.days} ${row.hours}`).join(' · ')}</span>
                                                        )}
                                                    </span>
                                                </label>
                                            ))}
                                            <InputError message={errors.pickup_branch_id} />
                                            {missingAtBranch.length > 0 && (
                                                <div role="status" className="rounded-xl border border-amber-300 bg-amber-50 px-4 py-3 text-sm text-amber-900">
                                                    <p>{NOT_IN_BRANCH_NOTICE}</p>
                                                    <ul className="mt-2 list-disc pl-5">
                                                        {missingAtBranch.map((item) => (
                                                            <li key={item.uniqueId}>
                                                                {item.name}
                                                                <span className="text-amber-800/80"> · {[item.selectedScent, item.selectedOption].filter(Boolean).join(' · ')}</span>
                                                            </li>
                                                        ))}
                                                    </ul>
                                                </div>
                                            )}
                                            <p className="text-xs text-gray-500">Te avisamos por WhatsApp cuando tu pedido esté listo para recoger.</p>
                                        </fieldset>
                                    )}

                                    {needsAddress && (
                                        <div className="space-y-4">
                                            <Field label="Calle, número y colonia" error={errors.shipping_address}>
                                                <textarea className={inputClass} rows={2} value={data.shipping_address} onChange={(e) => setData('shipping_address', e.target.value)} autoComplete="street-address" />
                                            </Field>
                                            <div className={`grid gap-4 ${national ? 'sm:grid-cols-3' : 'sm:grid-cols-2'}`}>
                                                <Field label="Ciudad" error={errors.shipping_city}>
                                                    <input className={inputClass} placeholder={national ? '' : 'Torreón'} value={data.shipping_city} onChange={(e) => setData('shipping_city', e.target.value)} autoComplete="address-level2" />
                                                </Field>
                                                {national && (
                                                    <Field label="Estado" error={errors.shipping_state}>
                                                        <input className={inputClass} value={data.shipping_state} onChange={(e) => setData('shipping_state', e.target.value)} autoComplete="address-level1" />
                                                    </Field>
                                                )}
                                                <Field label="C.P." error={errors.shipping_postal_code}>
                                                    <input className={inputClass} inputMode="numeric" maxLength={5} value={data.shipping_postal_code} onChange={(e) => setData('shipping_postal_code', e.target.value)} autoComplete="postal-code" />
                                                </Field>
                                            </div>
                                            {outOfArea && (
                                                <p className="rounded-xl bg-amber-50 p-3 text-sm text-amber-800" role="status">
                                                    Ese código postal está fuera de Torreón, Gómez Palacio y Lerdo. Tu pedido se registra como envío nacional.
                                                </p>
                                            )}
                                            {quoted && (
                                                <p className="text-sm text-gray-600">
                                                    No se cobra nada ahora: te contactamos por WhatsApp con el costo del envío y la forma de pago.
                                                </p>
                                            )}
                                        </div>
                                    )}
                                </section>

                                <section className="bg-white p-6 rounded-3xl shadow-sm border border-gray-100 space-y-4">
                                    <h2 className="font-bold text-lg">¿Es para un evento?</h2>
                                    <Field label="Fecha en que lo necesitas (opcional)" error={errors.required_date}>
                                        <input type="date" className={inputClass} value={data.required_date} onChange={(e) => setData('required_date', e.target.value)} />
                                    </Field>
                                    <Field label="Notas (opcional)" error={errors.notes}>
                                        <textarea className={inputClass} rows={3} placeholder="Baby shower, boda, colores, etc." value={data.notes} onChange={(e) => setData('notes', e.target.value)} />
                                    </Field>
                                </section>
                            </div>

                            <aside className="bg-white p-6 rounded-3xl shadow-sm border border-gray-100 h-fit space-y-4 lg:sticky lg:top-6">
                                <h2 className="font-bold text-lg">Resumen</h2>
                                <ul className="divide-y text-sm">
                                    {cart.map((item) => (
                                        <li key={item.uniqueId} className="py-2 flex justify-between gap-3">
                                            <span>
                                                {item.quantity} × {item.name}
                                                <span className="block text-xs text-gray-500">{[item.selectedScent, item.selectedSize, item.selectedOption].filter(Boolean).join(' · ')}</span>
                                            </span>
                                            <span className="font-medium whitespace-nowrap">${(item.price * item.quantity).toFixed(2)}</span>
                                        </li>
                                    ))}
                                </ul>
                                <div className="text-sm space-y-1 border-t pt-3">
                                    <div className="flex justify-between"><span>Subtotal</span><span>${cartTotal.toFixed(2)}</span></div>
                                    <div className="flex justify-between"><span>Envío</span><span>{quoted ? '$0.00 · por cotizar' : needsAddress && shippingCents === 0 ? 'Gratis' : `$${shipping.toFixed(2)}`}</span></div>
                                    <div className="flex justify-between font-black text-lg pt-2"><span>Total</span><span>${(cartTotal + shipping).toFixed(2)} MXN</span></div>
                                    <p className="text-xs text-gray-400">Precios con IVA incluido.</p>
                                </div>

                                {itemErrors.length > 0 && (
                                    <div className="rounded-xl bg-red-50 p-3 text-sm text-red-700">{itemErrors.map((m) => <p key={m}>{m}</p>)}</div>
                                )}
                                <InputError message={errors.payment} />

                                <label className="flex items-start gap-2 text-sm text-gray-600">
                                    <input type="checkbox" className="mt-1 rounded" checked={data.privacy_accepted} onChange={(e) => setData('privacy_accepted', e.target.checked)} required />
                                    <span>
                                        He leído y acepto los{' '}
                                        <a href={route('terms')} target="_blank" rel="noopener noreferrer" className="font-bold underline">términos y condiciones</a>,
                                        la{' '}
                                        <a href={route('returns')} target="_blank" rel="noopener noreferrer" className="font-bold underline">política de devoluciones</a>{' '}
                                        y el{' '}
                                        <a href={route('privacy')} target="_blank" rel="noopener noreferrer" className="font-bold underline">aviso de privacidad</a>.
                                    </span>
                                </label>
                                <InputError message={errors.privacy_accepted} />
                                <PrivacyNotice purpose="registrar, cobrar y entregar tu pedido, y enviarte avisos sobre él" />

                                {quoted ? (
                                    <button type="submit" disabled={processing} className="w-full bg-neutral-900 text-white py-4 rounded-full font-bold hover:bg-neutral-700 disabled:opacity-50 transition">
                                        {processing ? 'Enviando…' : 'Enviar pedido'}
                                    </button>
                                ) : onlinePaymentsEnabled ? (
                                    <button type="submit" disabled={processing} className="w-full bg-neutral-900 text-white py-4 rounded-full font-bold hover:bg-neutral-700 disabled:opacity-50 transition">
                                        {processing ? 'Preparando pago…' : 'Continuar al pago'}
                                    </button>
                                ) : (
                                    <p className="rounded-xl bg-amber-50 p-3 text-sm text-amber-800">
                                        Los pagos en línea no están disponibles en este momento. Intenta de nuevo más tarde.
                                    </p>
                                )}
                                {!quoted && <p className="text-xs text-gray-400 text-center">Pago seguro con Stripe: tarjeta, meses sin intereses, OXXO o SPEI.</p>}
                            </aside>
                        </form>
                    )}
                </div>
            </main>

            <Footer />
        </div>
    );
}
