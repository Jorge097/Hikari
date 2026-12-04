import React, { useEffect, useState } from 'react';
import { Head, Link } from '@inertiajs/react';
import Navbar from '@/Components/Navbar';
import { MAX_QUANTITY, useCart } from '@/Hooks/useCart';
import Footer from '@/Components/Footer';
import { getPreferredBranch, isInStockAt, NOT_IN_BRANCH_NOTICE, setPreferredBranch } from '@/Hooks/preferredBranch';

export default function ProductDetail({ auth, product, relatedProducts, scents, sizes, option, branches = [], inStock = null }) {

    const { addToCart } = useCart();

    const [quantity, setQuantity] = useState(1);
    const [selectedScent, setSelectedScent] = useState('');
    const [selectedSize, setSelectedSize] = useState('');
    const [selectedOption, setSelectedOption] = useState('');
    const [branchId, setBranchId] = useState(null);
    const [showMessage, setShowMessage] = useState(false);

    // Local elegido antes (catálogo o checkout), si sigue activo
    useEffect(() => {
        const saved = getPreferredBranch();
        if (branches.some((branch) => branch.id === saved)) setBranchId(saved);
    }, [branches]);

    const chooseBranch = (value) => {
        const id = Number(value) || null;
        setBranchId(id);
        setPreferredBranch(id);
    };

    // Bajo pedido (inStock null) no muestra disponibilidad
    const branch = branches.find((b) => b.id === branchId);
    const variantChosen = selectedScent && (!option || selectedOption);
    const availability = inStock !== null && branch && variantChosen
        ? (isInStockAt(inStock, branch.id, selectedScent, option ? selectedOption : '') ? 'available' : 'missing')
        : null;

    const isImperial = product.category?.slug === 'Luminaria Imperial';

    // Precio con el extra del tamaño (igual que el servidor)
    const extraPrice = isImperial
        ? Number(sizes?.find((s) => s.name === selectedSize)?.extra_price ?? 0)
        : 0;
    const unitPrice = Number(product.price) + extraPrice;

    const handleAddToCart = () => {

        if (!selectedScent) return;

        if (isImperial && !selectedSize) return;

        if (option && !selectedOption) return;

        const sizeValue = isImperial ? selectedSize : product.size;

        const customizedItem = {
            ...product,
            price: unitPrice,
            selectedScent,
            selectedSize: sizeValue,
            selectedOption: option ? selectedOption : null,
            optionLabel: option ? option.label : null,
            uniqueId: `${product.id}-${selectedScent}-${sizeValue}-${option ? selectedOption : ''}`
        };

        addToCart(customizedItem, quantity);

        setShowMessage(true);
        setTimeout(() => setShowMessage(false), 3000);
    };

    return (
        <>
            <Head title={`${product.name} - Hikari`} />

            <div className="min-h-screen bg-neutral-50 font-sans pb-20">
                <Navbar auth={auth} />

                <div className="max-w-7xl mx-auto px-6 mt-12">

                    <div className="flex flex-col md:flex-row gap-12 bg-white p-8 rounded-3xl shadow-sm">

                        {/* Imagen */}
                        <div className="w-full md:w-1/2">
                            <div className="aspect-square rounded-2xl overflow-hidden bg-gray-100 relative">
                                {product.image ? (
                                    <img
                                        src={`/storage/${product.image}`}
                                        alt={product.name}
                                        className="w-full h-full object-cover"
                                    />
                                ) : (
                                    <div className="w-full h-full grid place-items-center text-7xl font-black text-neutral-300" aria-hidden="true">
                                        {product.name.charAt(0)}
                                    </div>
                                )}
                            </div>
                        </div>

                        {/* Información */}
                        <div className="w-full md:w-1/2 flex flex-col justify-center">

                            <p className="text-sm text-orange-600 font-bold uppercase tracking-widest mb-2">
                                {product.category?.name}
                            </p>

                            <h1 className="text-4xl font-bold text-neutral-900 mb-4">
                                {product.name}
                            </h1>

                            <p className="text-3xl text-neutral-800 font-medium mb-2">
                                ${unitPrice.toFixed(2)}
                            </p>

                            {!isImperial && (
                                <p className="text-sm text-neutral-500 mb-6">
                                    Tamaño: {product.size}
                                </p>
                            )}

                            <div className="prose text-neutral-600 mb-8">
                                <p>{product.description}</p>
                            </div>

                            {/* Aroma */}
                            <div className="mb-6">
                                <label className="block text-sm font-bold mb-2">
                                    Aroma
                                </label>

                                <select
                                    value={selectedScent}
                                    onChange={(e) => setSelectedScent(e.target.value)}
                                    className="w-full border rounded-xl p-3"
                                >
                                    <option value="">Selecciona un aroma</option>

                                    {scents?.map((scent) => (
                                        <option key={scent.id} value={scent.name}>
                                            {scent.name}
                                        </option>
                                    ))}
                                </select>
                            </div>

                            {/* Color o etiqueta */}
                            {option && (
                                <fieldset className="mb-6">
                                    <legend className="block text-sm font-bold mb-2">{option.label}</legend>
                                    <div className="flex flex-wrap gap-2">
                                        {option.values.map((value) => (
                                            <button
                                                key={value}
                                                type="button"
                                                aria-pressed={selectedOption === value}
                                                onClick={() => setSelectedOption(value)}
                                                className={`min-h-11 px-4 rounded-full border text-sm font-semibold transition-colors ${selectedOption === value ? 'bg-neutral-900 text-white border-neutral-900' : 'bg-white border-gray-300 hover:border-neutral-900'}`}
                                            >
                                                {value}
                                            </button>
                                        ))}
                                    </div>
                                </fieldset>
                            )}

                            {/* Tamaño solo para imperiales */}
                            {isImperial && (
                                <div className="mb-6">
                                    <label className="block text-sm font-bold mb-2">
                                        Tamaño
                                    </label>

                                    <select
                                        value={selectedSize}
                                        onChange={(e) => setSelectedSize(e.target.value)}
                                        className="w-full border rounded-xl p-3"
                                    >
                                        <option value="">Selecciona un tamaño</option>

                                        {sizes?.map((size) => (
                                            <option key={size.id} value={size.name}>
                                                {size.name}
                                                {Number(size.extra_price) > 0 ? ` (+$${Number(size.extra_price).toFixed(2)})` : ''}
                                            </option>
                                        ))}
                                    </select>
                                </div>
                            )}

                            {/* Local para recoger */}
                            {branches.length > 0 && (
                                <div className="mb-6">
                                    <label htmlFor="pickup-branch" className="block text-sm font-bold mb-2">
                                        ¿En qué local la recoges?
                                    </label>

                                    <select
                                        id="pickup-branch"
                                        value={branchId ?? ''}
                                        onChange={(e) => chooseBranch(e.target.value)}
                                        className="w-full border rounded-xl p-3"
                                    >
                                        <option value="">Aún no sé / envío a domicilio</option>
                                        {branches.map((b) => (
                                            <option key={b.id} value={b.id}>
                                                {b.name}{b.host_business ? ` (${b.host_business})` : ''}
                                            </option>
                                        ))}
                                    </select>

                                    <div aria-live="polite">
                                        {availability === 'available' && (
                                            <p className="mt-3 text-sm font-semibold text-green-700">
                                                ✓ Disponible en {branch.name} para recoger.
                                            </p>
                                        )}
                                        {availability === 'missing' && (
                                            <p className="mt-3 rounded-xl border border-amber-300 bg-amber-50 px-4 py-3 text-sm text-amber-900">
                                                {NOT_IN_BRANCH_NOTICE}
                                            </p>
                                        )}
                                        {inStock !== null && branch && !variantChosen && (
                                            <p className="mt-3 text-sm text-neutral-500">
                                                Elige {option ? `aroma y ${option.label.toLowerCase()}` : 'el aroma'} para ver si está en este local.
                                            </p>
                                        )}
                                    </div>
                                </div>
                            )}

                            {/* Cantidad */}
                            <div className="flex items-center gap-4 mb-6">

                                <button
                                    onClick={() => setQuantity(Math.max(1, quantity - 1))}
                                    className="px-3 py-1 border rounded"
                                >
                                    -
                                </button>

                                <span>{quantity}</span>

                                <button
                                    onClick={() => setQuantity(Math.min(MAX_QUANTITY, quantity + 1))}
                                    className="px-3 py-1 border rounded"
                                >
                                    +
                                </button>

                            </div>

                            <button
                                onClick={handleAddToCart}
                                disabled={!selectedScent || (isImperial && !selectedSize) || Boolean(option && !selectedOption)}
                                className="bg-neutral-900 text-white py-3 rounded-full font-bold hover:bg-orange-600 transition disabled:opacity-40 disabled:hover:bg-neutral-900"
                            >
                                Añadir al Carrito
                            </button>

                            {showMessage && (
                                <p className="mt-4 text-green-600 font-semibold">
                                    Tu producto ha sido añadido al carrito exitosamente!
                                </p>
                            )}

                        </div>
                    </div>

                    {/* Productos relacionados */}
                    {relatedProducts.length > 0 && (

                        <div className="mt-20">

                            <h2 className="text-2xl font-bold mb-8">
                                También podría gustarte
                            </h2>

                            <div className="grid grid-cols-2 md:grid-cols-4 gap-6">

                                {relatedProducts.map((related) => (

                                    <Link
                                        key={related.id}
                                        href={route('products.show', related.slug)}
                                        className="bg-white rounded-xl shadow-sm"
                                    >

                                        {related.image ? (
                                            <img
                                                src={`/storage/${related.image}`}
                                                alt={related.name}
                                                className="w-full h-48 object-cover"
                                            />
                                        ) : (
                                            <div className="w-full h-48 grid place-items-center bg-neutral-100 text-4xl font-black text-neutral-300" aria-hidden="true">
                                                {related.name.charAt(0)}
                                            </div>
                                        )}

                                        <div className="p-4">

                                            <h3 className="font-bold">
                                                {related.name}
                                            </h3>

                                            <p>${related.price}</p>

                                        </div>

                                    </Link>

                                ))}

                            </div>

                        </div>

                    )}

                </div>
            </div>

            <Footer />
        </>
    );
}