import { Head } from '@inertiajs/react'
import Navbar from '@/Components/Navbar'
import Footer from '@/Components/Footer'

export default function Conocenos({ branches = [] }) {

    return (
        <>
            <Head title="Conócenos - Hikari" />

            <div className="bg-[#fcfcfc] min-h-screen text-neutral-800">
                <Navbar />

                {/* HERO / SOMOS */}
                <section className="max-w-7xl mx-auto px-6 py-20 grid md:grid-cols-2 gap-16">

                    <div className="text-5xl md:text-6xl font-light leading-tight tracking-wide">
                        <p>SOMOS</p>
                        <p className="mt-4">HIKARI</p>
                        <p className="mt-4">CANDLES</p>
                        <p className="mt-4">& CO.</p>

                        <img
                            src="/images/ifra.png"
                            className="mt-16 w-64"
                        />
                    </div>

                    <div className="space-y-6 text-lg leading-relaxed">

                        <p>
                            <strong>HIKARI</strong> es un estudio creativo especializado en velas artesanales y experiencias sensoriales. <br />
                            Diseñamos piezas que acompañan momentos de calma, intención y significado, creadas para personas que buscan más que un objeto decorativo. <br />
                            Cada vela nace de un proceso consciente: desde la selección de materiales, la forma, el aroma y el simbolismo, hasta el uso que tendrá en el espacio y en la vida de quien la elige. <br />
                        </p>
                        <br />
                        <br />

                        <p className="font-semibold">
                            Nos distingue crear velas que liberan su aroma de forma sutil aun sin encenderse <br />
                        </p>
                        <p>
                            Pensadas desde el contexto emocional y cotidiano de cada colección, transformando la luz en un elemento de conexión, presencia y ritual. <br />
                            Creamos piezas atemporales, cuidadas en cada detalle, que invitan a pausar, habitar el momento y volver a lo esencial. <br />
                        </p>

                    </div>

                </section>


                {/* MATERIALES */}
                <section className="max-w-6xl mx-auto px-6 py-20 grid md:grid-cols-2 gap-20 items-center">

                    <div className="flex items-start gap-6">
                        <img src="/images/vela desc.png" className="w-24" />

                        <p className="text-lg leading-relaxed">
                            Nuestras velas de envase están elaboradas con cera de soya,
                            elegida por su combustión limpia y excelente liberación de aroma.
                        </p>
                    </div>


                    <div className="flex items-start gap-6">
                        <img src="/images/bubble desc.png" className="w-24" />

                        <p className="text-lg leading-relaxed">
                            Las velas de molde están elaboradas con cera especial para moldes
                            (cera de Malasia), seleccionada por su resistencia,
                            definición de forma y acabado detallado.
                        </p>
                    </div>

                </section>


                {/* REVIEWS 
                <section className="max-w-6xl mx-auto px-6 py-24">

                    <h2 className="text-5xl font-light mb-20">
                        REVIEWS
                    </h2>

                    <div className="relative flex justify-center items-center">

                        // VELA CENTRAL }
                        <img
                            src="/images/velas/Sagrada Familia.jpg"
                            className="w-72 relative z-10"
                        />

                        // Mensaje 1
                        <img
                            src="/images/review1.png"
                            className="absolute left-0 top-10 w-64 rounded-xl shadow-lg"
                        />

                        // Mensaje 2
                        <img
                            src="/images/review2.png"
                            className="absolute right-0 top-0 w-64 rounded-xl shadow-lg"
                        />

                        // Mensaje 3
                        <img
                            src="/images/review3.png"
                            className="absolute right-10 bottom-0 w-64 rounded-xl shadow-lg"
                        />

                        // Mensaje 4
                        <img
                            src="/images/review4.png"
                            className="absolute left-10 bottom-10 w-56 rounded-xl shadow-lg"
                        />

                    </div>

                </section>*/}


                {/* FAQ */}
                <section className="max-w-5xl mx-auto px-6 py-20">

                    <h2 className="text-5xl font-light mb-12">
                        FAQ
                    </h2>

                    <div className="space-y-10 text-lg">

                        <div>
                            <h3 className="font-semibold uppercase mb-2">
                                ¿Las velas son decorativas o se pueden encender?
                            </h3>

                            <p className="text-neutral-600">
                                La mayoría de nuestras piezas pueden encenderse.
                                Algunas están pensadas principalmente como elementos decorativos;
                                siempre te indicamos el uso ideal.
                            </p>
                        </div>


                        <div>
                            <h3 className="font-semibold uppercase mb-2">
                                ¿Qué hace diferente a Hikari?
                            </h3>

                            <p className="text-neutral-600">
                                El cuidado en el diseño, la selección de materiales y la creación de piezas con identidad,
                                pensadas tanto para el espacio como para quien las elige.
                            </p>
                        </div>


                        <div>
                            <h3 className="font-semibold uppercase mb-2">
                                ¿Cómo cuidar mi vela Hikari?
                            </h3>

                            <p className="text-neutral-600">
                                Recomendamos encendidos cortos, colocarla sobre superficies estables
                                y no dejarla sin supervisión.
                            </p>
                        </div>

                    </div>

                </section>

                {/* LOCALES */}
                {branches.length > 0 && (
                    <section id="locales" className="max-w-6xl mx-auto px-6 pb-24">
                        <div className="mb-12 max-w-2xl">
                            <p className="text-sm uppercase tracking-[0.2em] text-neutral-500 mb-3">Visítanos</p>
                            <h2 className="text-5xl font-light tracking-tight text-balance">
                                Nuestros locales
                            </h2>
                            <p className="mt-4 text-lg text-neutral-600 text-pretty">
                                Encuentra velas Hikari en {branches.length === 3 ? 'estos tres puntos' : 'estos puntos'} de La Laguna.
                            </p>
                        </div>

                        <ul className="grid gap-6 md:grid-cols-3">
                            {branches.map((branch) => (
                                <li
                                    key={branch.id}
                                    className="group flex flex-col rounded-3xl bg-white p-7 ring-1 ring-black/5 shadow-[0_1px_2px_rgba(0,0,0,.04),0_12px_32px_-16px_rgba(0,0,0,.18)] transition-[transform,box-shadow] duration-500 ease-[cubic-bezier(.22,1,.36,1)] hover:-translate-y-1 hover:shadow-[0_2px_4px_rgba(0,0,0,.06),0_24px_48px_-20px_rgba(0,0,0,.28)] motion-reduce:transition-none motion-reduce:hover:translate-y-0"
                                >
                                    {branch.host_business && (
                                        <p className="text-xs uppercase tracking-[0.18em] text-orange-600 mb-2">
                                            Dentro de {branch.host_business}
                                        </p>
                                    )}
                                    <h3 className="text-2xl font-semibold tracking-tight mb-4">{branch.name}</h3>

                                    <p className="text-neutral-700 leading-relaxed">{branch.address}</p>
                                    {branch.references && (
                                        <p className="mt-2 text-sm text-neutral-500">{branch.references}</p>
                                    )}

                                    <dl className="mt-6 space-y-1.5 border-t border-neutral-100 pt-5 text-sm">
                                        {branch.hours.map((row) => (
                                            <div key={row.days} className="flex justify-between gap-4">
                                                <dt className="text-neutral-500">{row.days}</dt>
                                                <dd className={`tabular-nums ${row.hours === 'Cerrado' ? 'text-neutral-400' : 'font-medium text-neutral-800'}`}>
                                                    {row.hours}
                                                </dd>
                                            </div>
                                        ))}
                                    </dl>

                                    {branch.phone && (
                                        <a href={`tel:${branch.phone.replace(/[^\d+]/g, '')}`} className="mt-4 text-sm text-neutral-600 hover:text-orange-600">
                                            Tel. {branch.phone}
                                        </a>
                                    )}

                                    {branch.maps_url?.startsWith('https://') && (
                                        <a
                                            href={branch.maps_url}
                                            target="_blank"
                                            rel="noopener noreferrer"
                                            className="mt-auto pt-6"
                                        >
                                            <span className="inline-flex items-center gap-2 rounded-full bg-neutral-900 px-5 py-2.5 text-sm font-semibold text-white transition-colors hover:bg-orange-600">
                                                Cómo llegar
                                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2" strokeLinecap="round" strokeLinejoin="round" className="h-4 w-4" aria-hidden="true">
                                                    <path d="M7 17L17 7M9 7h8v8" />
                                                </svg>
                                            </span>
                                            <span className="sr-only"> (abre Google Maps)</span>
                                        </a>
                                    )}
                                </li>
                            ))}
                        </ul>
                    </section>
                )}

            </div>
            <Footer />
        </>
    )
}