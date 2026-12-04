import React, { useEffect, useState } from 'react';
import { Head, Link, router } from '@inertiajs/react';
import Navbar from '@/Components/Navbar';
import Footer from '@/Components/Footer';
import { setPreferredBranch } from '@/Hooks/preferredBranch';

export default function VelasIndex({ auth, products, categories, branches = [], filters }) {

    const [searchTerm, setSearchTerm] = useState(filters.search || '');
    const activeBranch = branches.find((branch) => branch.id === filters.local);

    // El local filtrado queda como preferido para el producto y el checkout
    useEffect(() => {
        if (filters.local) setPreferredBranch(filters.local);
    }, [filters.local]);

    // Conserva los demás filtros; quita los vacíos de la URL
    const velasUrl = (changes) => {
        const params = { search: filters.search, category: filters.category, local: filters.local, ...changes };
        return route('velas', Object.fromEntries(Object.entries(params).filter(([, value]) => value)));
    };

    const activeCategoryName = categories.find(cat => cat.slug === filters.category)?.name;
    const activeCategoryDescription = categories.find(cat => cat.slug === filters.category)?.description;

    const handleSearch = (e) => {
        e.preventDefault();

        router.get(velasUrl({ search: searchTerm }), {}, { preserveState: true, replace: true });
    };

    return (
        <>
            <Head title="Catálogo de Velas - Hikari" />

            <div className="min-h-screen bg-neutral-50 font-sans pb-20">

                <Navbar auth={auth} />

                <div className="max-w-7xl mx-auto px-6 mt-10">

                    <div className="mb-10 text-center max-w-3xl mx-auto">

                        <h1 className="text-4xl font-bold text-neutral-900">
                            {activeCategoryName ? activeCategoryName : 'Nuestras Velas'}
                        </h1>

                        {activeCategoryDescription && (
                            <p className="mt-4 text-neutral-600 leading-relaxed">
                                {activeCategoryDescription}
                            </p>
                        )}

                    </div>

                    <div className="flex flex-col md:flex-row gap-10">

                        {/* SIDEBAR */}
                        <aside className="w-full md:w-1/4 md:sticky md:top-24 h-fit">

                            <form onSubmit={handleSearch} className="mb-8">

                                <div className="relative">
                                    <input
                                        type="text"
                                        placeholder="Buscar..."
                                        className="w-full border rounded-full py-3 px-5 focus:ring-2 focus:ring-orange-200"
                                        value={searchTerm}
                                        onChange={(e) => setSearchTerm(e.target.value)}
                                    />
                                </div>

                            </form>

                            <div className="bg-white p-6 rounded-3xl shadow-sm border border-gray-100">

                                <h3 className="font-bold mb-4">Categorías</h3>

                                <ul className="space-y-3">

                                    <li>
                                        <Link
                                            href={velasUrl({ category: null })}
                                            className={!filters.category ? 'text-orange-600 font-bold' : 'text-neutral-500 hover:text-orange-600'}
                                        >
                                            Todas
                                        </Link>
                                    </li>

                                    {categories.map((cat) => (

                                        <li key={cat.id}>
                                            <Link
                                                href={velasUrl({ category: cat.slug })}
                                                className={filters.category === cat.slug
                                                    ? 'text-orange-600 font-bold'
                                                    : 'text-neutral-500 hover:text-orange-600'}
                                            >
                                                {cat.name}
                                            </Link>
                                        </li>

                                    ))}

                                </ul>

                            </div>

                            {branches.length > 0 && (
                                <div className="bg-white p-6 rounded-3xl shadow-sm border border-gray-100 mt-6">

                                    <h3 className="font-bold mb-1">Disponible en</h3>
                                    <p className="text-xs text-neutral-500 mb-4">Velas que ya están en el local para recoger.</p>

                                    <ul className="space-y-3">
                                        <li>
                                            <Link
                                                href={velasUrl({ local: null })}
                                                onClick={() => setPreferredBranch(null)}
                                                className={!filters.local ? 'text-orange-600 font-bold' : 'text-neutral-500 hover:text-orange-600'}
                                            >
                                                Todos los locales
                                            </Link>
                                        </li>
                                        {branches.map((branch) => (
                                            <li key={branch.id}>
                                                <Link
                                                    href={velasUrl({ local: branch.id })}
                                                    className={filters.local === branch.id
                                                        ? 'text-orange-600 font-bold'
                                                        : 'text-neutral-500 hover:text-orange-600'}
                                                >
                                                    {branch.name}
                                                    {branch.host_business && (
                                                        <span className="block text-xs font-normal text-neutral-400">{branch.host_business}</span>
                                                    )}
                                                </Link>
                                            </li>
                                        ))}
                                    </ul>

                                </div>
                            )}

                        </aside>

                        {/* GRID PRODUCTOS */}
                        <div className="w-full md:w-3/4">

                            {activeBranch && (
                                <p className="mb-6 text-sm text-neutral-600">
                                    Velas disponibles en <strong>{activeBranch.name}</strong> para recoger.
                                </p>
                            )}

                            {products.length === 0 && (
                                <p className="py-16 text-center text-neutral-500">
                                    {activeBranch
                                        ? 'Por ahora no hay velas de esta búsqueda en este local. Puedes pedirla y llega en mínimo 2 días hábiles.'
                                        : 'No encontramos velas con esa búsqueda.'}
                                </p>
                            )}

                            <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-8">

                                {products.map((product) => (

                                    <Link
                                        key={product.id}
                                        href={route('products.show', product.slug)}
                                        className="group relative bg-white rounded-2xl shadow-sm overflow-hidden border border-gray-100 hover:shadow-md transition"
                                    >

                                        <div className="aspect-square relative overflow-hidden bg-gray-100">

                                            <img
                                                src={`/storage/${product.image}`}
                                                alt={product.name}
                                                className="w-full h-full object-cover group-hover:scale-105 transition duration-700"
                                                onError={(e) => {
                                                    e.target.src = "https://placehold.co/400x400/orange/white?text=Sin+Foto"
                                                }}
                                            />

                                        </div>

                                        <div className="p-5">

                                            <h3 className="text-lg font-bold text-neutral-900 group-hover:text-orange-600 transition truncate">
                                                {product.name}
                                            </h3>
                                            <p className="mt-2 text-x2 text-neutral-800">
                                                {product.size}
                                            </p>

                                            <p className="mt-2 text-xl font-bold text-neutral-800">
                                                ${product.price}
                                            </p>

                                        </div>

                                    </Link>

                                ))}

                            </div>

                        </div>

                    </div>

                </div>

            </div>
            <Footer />
        </>
    );
}