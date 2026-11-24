import { Link } from '@inertiajs/react';
import { useCallback, useEffect, useMemo, useRef, useState } from 'react';

const PER_PAGE = 5;
const INTERVAL_MS = 4000;
const FALLBACK_IMG = 'https://placehold.co/400x600/orange/white?text=Sin+Foto';

const money = new Intl.NumberFormat('es-MX', { style: 'currency', currency: 'MXN' });

// Grupos de 5; el último se completa con los primeros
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

function Arrow({ side, onClick }) {
    const next = side === 'right';
    return (
        <button
            type="button"
            onClick={onClick}
            aria-label={next ? 'Siguientes velas' : 'Velas anteriores'}
            className={`absolute top-[38%] z-20 flex h-11 w-11 -translate-y-1/2 items-center justify-center rounded-full bg-white/90 text-neutral-900 shadow-[0_2px_6px_rgba(0,0,0,.08),0_12px_24px_-8px_rgba(0,0,0,.3)] ring-1 ring-black/5 backdrop-blur transition-[transform,background-color,color] duration-300 ease-[cubic-bezier(.22,1,.36,1)] hover:scale-110 hover:bg-neutral-900 hover:text-white active:scale-95 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-orange-500 ${next ? 'right-0 translate-x-1/2' : 'left-0 -translate-x-1/2'}`}
        >
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2" strokeLinecap="round" strokeLinejoin="round" className="h-5 w-5" aria-hidden="true">
                <path d={next ? 'M9 6l6 6-6 6' : 'M15 6l-6 6 6 6'} />
            </svg>
        </button>
    );
}

// Escritorio: 5 a la vez, cambia solo cada 4 s deslizándose a la derecha
function DesktopRotator({ products }) {
    const pages = useMemo(() => chunk(products), [products]);
    const [page, setPage] = useState(0);
    const [leaving, setLeaving] = useState(null);
    const [back, setBack] = useState(false); // true = hacia la izquierda
    const [paused, setPaused] = useState(false);
    const [tick, setTick] = useState(0); // reinicia el temporizador al usar flechas
    const canRotate = pages.length > 1;

    const goTo = useCallback((next, reverse) => {
        setPage((current) => {
            if (next === current) return current;
            setLeaving(current);
            setBack(reverse);
            return next;
        });
        setTick((t) => t + 1);
    }, []);

    const step = useCallback((delta) => {
        setPage((current) => {
            setLeaving(current);
            setBack(delta < 0);
            return (current + delta + pages.length) % pages.length;
        });
        setTick((t) => t + 1);
    }, [pages.length]);

    useEffect(() => {
        if (!canRotate || paused) return;
        const timer = setInterval(() => {
            if (document.hidden) return;
            setPage((current) => {
                setLeaving(current);
                setBack(false);
                return (current + 1) % pages.length;
            });
        }, INTERVAL_MS);
        return () => clearInterval(timer);
    }, [canRotate, paused, pages.length, tick]);

    const animating = leaving !== null;
    const inClass = animating ? (back ? 'hk-slide-in-rev' : 'hk-slide-in') : '';
    const cardClass = animating ? (back ? 'hk-card-in-rev' : 'hk-card-in') : '';

    return (
        <div
            className="relative hidden lg:block"
            role="region"
            aria-roledescription="carrusel"
            aria-label="Productos destacados"
            onMouseEnter={() => setPaused(true)}
            onMouseLeave={() => setPaused(false)}
            onFocus={() => setPaused(true)}
            onBlur={(e) => { if (!e.currentTarget.contains(e.relatedTarget)) setPaused(false); }}
            onKeyDown={(e) => {
                if (!canRotate) return;
                if (e.key === 'ArrowRight') step(1);
                if (e.key === 'ArrowLeft') step(-1);
            }}
        >
            <div className="relative overflow-hidden">
                {/* Página actual en flujo (reserva la altura) */}
                <div key={`in-${page}`} className={`grid grid-cols-5 gap-6 ${inClass}`}>
                    {pages[page].map((product, i) => (
                        <div key={`${product.id}-${i}`} className={cardClass} style={{ animationDelay: `${(back ? PER_PAGE - 1 - i : i) * 50}ms` }}>
                            <ProductCard product={product} eager={page === 0} />
                        </div>
                    ))}
                </div>
                {animating && (
                    <div
                        key={`out-${leaving}`}
                        aria-hidden="true"
                        inert=""
                        className={`pointer-events-none absolute inset-0 grid grid-cols-5 gap-6 ${back ? 'hk-slide-out-rev' : 'hk-slide-out'}`}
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
                <>
                    <Arrow side="left" onClick={() => step(-1)} />
                    <Arrow side="right" onClick={() => step(1)} />

                    <div className="mt-10 flex justify-center gap-2">
                        {pages.map((_, i) => (
                            <button
                                key={i}
                                type="button"
                                onClick={() => goTo(i, i < page)}
                                aria-label={`Ver grupo ${i + 1} de ${pages.length}`}
                                aria-current={i === page}
                                className="relative h-2 w-10 overflow-hidden rounded-full bg-neutral-200 outline-none focus-visible:ring-2 focus-visible:ring-orange-500 focus-visible:ring-offset-2"
                            >
                                {/* Barra de progreso del grupo actual */}
                                {i === page && (
                                    <span
                                        key={`p-${page}-${tick}`}
                                        className={`absolute inset-0 origin-left rounded-full bg-neutral-900 ${paused ? '' : 'hk-progress'}`}
                                        style={{ animationDuration: `${INTERVAL_MS}ms` }}
                                    />
                                )}
                            </button>
                        ))}
                    </div>
                </>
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
