import { Link } from '@inertiajs/react';
import { useCallback, useEffect, useMemo, useRef, useState } from 'react';

const PER_PAGE = 4;
const INTERVAL_MS = 4000;
const FALLBACK_IMG = 'https://placehold.co/400x600/orange/white?text=Sin+Foto';

const money = new Intl.NumberFormat('es-MX', { style: 'currency', currency: 'MXN' });

// Grupos de 4; el último se completa con los primeros
function chunk(items) {
    if (items.length <= PER_PAGE) return [items];
    const pages = [];
    for (let i = 0; i < items.length; i += PER_PAGE) {
        const page = items.slice(i, i + PER_PAGE);
        let filler = 0;
        while (page.length < PER_PAGE) page.push(items[filler++]);
        pages.push(page);
    }
    return pages;
}

function ProductCard({ product, eager = false }) {
    return (
        <Link href={route('products.show', product.slug)} className="group block outline-none">
            <div className="relative mb-4 aspect-[3/4] overflow-hidden rounded-2xl bg-neutral-200 shadow-[0_1px_2px_rgba(0,0,0,.06),0_12px_24px_-12px_rgba(0,0,0,.25)] ring-orange-500 ring-offset-2 transition-shadow duration-500 group-hover:shadow-[0_2px_4px_rgba(0,0,0,.08),0_24px_40px_-16px_rgba(0,0,0,.35)] group-focus-visible:ring-2">
                <img
                    src={`/storage/${product.image}`}
                    alt={product.name}
                    width="400"
                    height="533"
                    loading={eager ? 'eager' : 'lazy'}
                    decoding="async"
                    draggable="false"
                    className="h-full w-full object-cover transition-transform duration-700 ease-[cubic-bezier(.22,1,.36,1)] group-hover:scale-105"
                    onError={(e) => { e.currentTarget.src = FALLBACK_IMG; }}
                />
                {product.is_seasonal && (
                    <span className="absolute left-3 top-3 rounded-full bg-red-500 px-2.5 py-1 text-xs font-bold tracking-wide text-white">
                        TEMPORADA
                    </span>
                )}
            </div>
            <h3 className="text-base font-semibold leading-snug transition-colors group-hover:text-orange-600 sm:text-lg">{product.name}</h3>
            <p className="font-bold text-neutral-900">{money.format(Number(product.price))}</p>
        </Link>
    );
}

// Escritorio: 4 a la vez, cambia solo cada 4 s deslizándose a la derecha
function DesktopRotator({ products }) {
    const pages = useMemo(() => chunk(products), [products]);
    const [page, setPage] = useState(0);
    const [leaving, setLeaving] = useState(null);
    const [paused, setPaused] = useState(false);
    const canRotate = pages.length > 1;

    const goTo = useCallback((next) => {
        setPage((current) => {
            if (next === current) return current;
            setLeaving(current);
            return next;
        });
    }, []);

    useEffect(() => {
        if (!canRotate || paused) return;
        const timer = setInterval(() => {
            if (document.hidden) return;
            setPage((current) => {
                setLeaving(current);
                return (current + 1) % pages.length;
            });
        }, INTERVAL_MS);
        return () => clearInterval(timer);
    }, [canRotate, paused, pages.length]);

    return (
        <div
            className="hidden lg:block"
            role="region"
            aria-roledescription="carrusel"
            aria-label="Productos destacados"
            onMouseEnter={() => setPaused(true)}
            onMouseLeave={() => setPaused(false)}
            onFocus={() => setPaused(true)}
            onBlur={(e) => { if (!e.currentTarget.contains(e.relatedTarget)) setPaused(false); }}
        >
            <div className="relative overflow-hidden">
                {/* Página actual en flujo (reserva la altura) */}
                <div key={`in-${page}`} className={`grid grid-cols-4 gap-8 ${leaving !== null ? 'hk-slide-in' : ''}`}>
                    {pages[page].map((product, i) => (
                        <div key={`${product.id}-${i}`} className={leaving !== null ? 'hk-card-in' : ''} style={{ animationDelay: `${i * 60}ms` }}>
                            <ProductCard product={product} eager={page === 0} />
                        </div>
                    ))}
                </div>
                {leaving !== null && (
                    <div
                        key={`out-${leaving}`}
                        aria-hidden="true"
                        inert=""
                        className="hk-slide-out pointer-events-none absolute inset-0 grid grid-cols-4 gap-8"
                        onAnimationEnd={(e) => { if (e.target === e.currentTarget) setLeaving(null); }}
                    >
                        {pages[leaving].map((product, i) => (
                            <div key={`${product.id}-${i}`}>
                                <ProductCard product={product} />
                            </div>
                        ))}
                    </div>
                )}
            </div>

            {canRotate && (
                <div className="mt-10 flex justify-center gap-2">
                    {pages.map((_, i) => (
                        <button
                            key={i}
                            type="button"
                            onClick={() => goTo(i)}
                            aria-label={`Ver grupo ${i + 1} de ${pages.length}`}
                            aria-current={i === page}
                            className="group/dot relative h-2 w-10 overflow-hidden rounded-full bg-neutral-200 outline-none focus-visible:ring-2 focus-visible:ring-orange-500 focus-visible:ring-offset-2"
                        >
                            {/* Barra de progreso del grupo actual */}
                            {i === page && (
                                <span
                                    key={`p-${page}`}
                                    className={`absolute inset-0 origin-left rounded-full bg-neutral-900 ${paused ? '' : 'hk-progress'}`}
                                    style={{ animationDuration: `${INTERVAL_MS}ms` }}
                                />
                            )}
                        </button>
                    ))}
                </div>
            )}
        </div>
    );
}

// Móvil y tablet: fila que se desliza con el dedo
function TouchRow({ products }) {
    const trackRef = useRef(null);
    const barRef = useRef(null);

    // Barra de avance según el scroll
    useEffect(() => {
        const track = trackRef.current;
        const bar = barRef.current;
        if (!track || !bar) return;
        let frame = 0;
        const update = () => {
            frame = 0;
            const max = track.scrollWidth - track.clientWidth;
            const seen = max > 0 ? (track.scrollLeft + track.clientWidth) / track.scrollWidth : 1;
            bar.style.transform = `scaleX(${seen})`;
        };
        const onScroll = () => { if (!frame) frame = requestAnimationFrame(update); };
        update();
        track.addEventListener('scroll', onScroll, { passive: true });
        window.addEventListener('resize', onScroll);
        return () => {
            cancelAnimationFrame(frame);
            track.removeEventListener('scroll', onScroll);
            window.removeEventListener('resize', onScroll);
        };
    }, [products]);

    return (
        <div className="lg:hidden" role="region" aria-roledescription="carrusel" aria-label="Productos destacados">
            <ul
                ref={trackRef}
                className="hk-no-scrollbar -mx-6 flex snap-x snap-mandatory gap-4 overflow-x-auto overscroll-x-contain scroll-px-6 px-6 pb-2 sm:gap-6"
            >
                {products.map((product, i) => (
                    <li key={product.id} className="hk-touch-card shrink-0 basis-[44%] snap-start sm:basis-[30%]">
                        <ProductCard product={product} eager={i < 3} />
                    </li>
                ))}
            </ul>

            {products.length > 2 && (
                <div className="mx-auto mt-6 h-1 w-32 overflow-hidden rounded-full bg-neutral-200" aria-hidden="true">
                    <div
                        ref={barRef}
                        className="h-full w-full origin-left rounded-full bg-neutral-900 transition-transform duration-150 ease-out"
                    />
                </div>
            )}
        </div>
    );
}

export default function FeaturedCarousel({ products }) {
    if (!products?.length) return null;

    return (
        <>
            <DesktopRotator products={products} />
            <TouchRow products={products} />
        </>
    );
}
