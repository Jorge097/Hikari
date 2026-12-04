import { Link, Head } from '@inertiajs/react';
import React, { useState, useEffect } from 'react';
import Navbar from '@/Components/Navbar';
import Footer from '@/Components/Footer';
import FeaturedCarousel from '@/Components/FeaturedCarousel';

const FALLBACK_IMG = 'https://placehold.co/600x600/orange/white?text=Hikari';

/* --- TARJETA DE CATEGORÍA: fotos de sus velas en fundido (diseño de producción) --- */
function CategoryCard({ category }) {
    const images = category.products?.length
        ? category.products.map((p) => `/storage/${p.image}`)
        : [FALLBACK_IMG];

    const [current, setCurrent] = useState(0);

    useEffect(() => {
        if (images.length <= 1) return;
        const timer = setInterval(() => setCurrent((prev) => (prev + 1) % images.length), 3000);
        return () => clearInterval(timer);
    }, [images.length]);

    return (
        <Link
            href={route('velas', { category: category.slug })}
            className="group relative flex h-96 flex-col justify-center overflow-hidden rounded-3xl bg-neutral-200 shadow-sm outline-none focus-visible:ring-2 focus-visible:ring-orange-500 focus-visible:ring-offset-2"
        >
            {images.map((img, index) => (
                <img
                    key={img}
                    src={img}
                    alt=""
                    loading="lazy"
                    decoding="async"
                    className={`absolute inset-0 h-full w-full object-cover transition-opacity duration-1000 ease-in-out ${index === current ? 'opacity-100' : 'opacity-0'}`}
                    onError={(e) => { e.currentTarget.src = FALLBACK_IMG; }}
                />
            ))}
            {/* Oscurece para leer el texto; en hover sube por opacidad */}
            <div className="absolute inset-0 bg-black/40" />
            <div className="absolute inset-0 bg-black/15 opacity-0 transition-opacity duration-500 group-hover:opacity-100" />

            <div className="relative p-6 text-center">
                <span className="inline-block text-2xl font-bold uppercase tracking-wide text-white drop-shadow-lg transition-transform duration-300 group-hover:scale-110 motion-reduce:group-hover:scale-100">
                    {category.name}
                </span>
            </div>
        </Link>
    );
}

/* --- COMPONENTE PRINCIPAL WELCOME --- */
export default function Welcome({ auth, products, categories }) {

    return (
        <>
            <Head title="Hikari - Velas Artesanales" />

            <div className="min-h-screen bg-neutral-50 text-neutral-800 font-sans">

                {/* --- NAVBAR --- */}
                <Navbar auth={auth} />

                {/* --- HEADER --- */}
                <header className="relative bg-[#FFE5FC] rounded-3xl mx-4 overflow-hidden h-[500px] flex items-center justify-center text-center px-4 mt-6">
                    <div className="relative z-10 max-w-2xl">
                        <h1 className="text-5xl md:text-7xl font-bold mb-6 text-neutral-900">
                            Ilumina tus momentos.
                        </h1>
                        <p className="text-lg text-neutral-600 mb-8">
                            LA FRAGANCIA ES LA GARANTIA QUE NOS <br />
                            DISTINGUE COMO LA MEJOR OPCION
                        </p>
                        <Link href={route('velas')} className="bg-neutral-900 text-white px-8 py-4 rounded-full font-semibold hover:bg-orange-600 transition shadow-lg">
                            Ver Catálogo
                        </Link>
                    </div>
                </header>

                {/* --- PRODUCTOS DESTACADOS --- */}
                <section id="productos" className="pt-20 pb-4 max-w-7xl mx-auto px-6">
                    <div className="flex justify-between items-end mb-10">
                        <h2 className="text-3xl font-bold text-balance">Productos Destacados</h2>
                        <Link href={route('velas')} className="text-orange-600 font-medium hover:underline shrink-0">Ver todo &rarr;</Link>
                    </div>
                    <FeaturedCarousel products={products} />
                </section>

                {/* --- SECCIÓN DE CATEGORIAS --- */}
                <section id="categorias" className="py-16 max-w-7xl mx-auto px-6">
                    <h2 className="text-3xl font-bold mb-10 text-center">Explora nuestras Categorías</h2>
                    <div className="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-6">
                        {categories.map((cat) => (
                            <CategoryCard key={cat.id} category={cat} />
                        ))}
                    </div>
                </section>

            </div>
            <Footer />
        </>
    );
}