import { Head } from '@inertiajs/react';
import Navbar from '@/Components/Navbar';
import Footer from '@/Components/Footer';

// Estructura según el art. 15 de la LFPDPPP (DOF 20-03-2025)
const SECTIONS = [
    ['responsable', 'Responsable'],
    ['datos', 'Datos que tratamos'],
    ['finalidades', 'Para qué los usamos'],
    ['limitar', 'Cómo limitar su uso'],
    ['terceros', 'Con quién los compartimos'],
    ['arco', 'Tus derechos ARCO'],
    ['conservacion', 'Conservación y seguridad'],
    ['cookies', 'Cookies'],
    ['cambios', 'Cambios a este aviso'],
    ['autoridad', 'Autoridad'],
];

function Section({ id, n, title, children }) {
    return (
        <section id={id} className="scroll-mt-28 border-t border-neutral-200 pt-10">
            <div className="flex items-baseline gap-4">
                <span className="w-8 shrink-0 text-sm font-semibold tabular-nums text-orange-600">{String(n).padStart(2, '0')}</span>
                <h2 className="text-2xl font-semibold tracking-tight text-neutral-900 text-balance">{title}</h2>
            </div>
            <div className="mt-5 space-y-4 pl-12 text-[17px] leading-relaxed text-neutral-700 text-pretty [&_li]:pl-1 [&_ul]:list-disc [&_ul]:space-y-2 [&_ul]:pl-5 [&_ul]:marker:text-neutral-400">
                {children}
            </div>
        </section>
    );
}

// Dato pendiente de completar por el responsable
const pending = (value, label) => value || <mark className="rounded bg-amber-100 px-1 text-amber-900">[{label} pendiente]</mark>;

export default function AvisoPrivacidad({ auth, privacy }) {
    const contact = privacy.email
        ? <a href={`mailto:${privacy.email}`} className="font-semibold text-neutral-900 underline underline-offset-4 hover:text-orange-600">{privacy.email}</a>
        : pending(null, 'correo de contacto');
    const responsible = pending(privacy.responsible, 'nombre del responsable');

    return (
        <div className="flex min-h-screen flex-col bg-[#fcfcfc]">
            <Head title="Aviso de privacidad - Hikari" />
            <Navbar auth={auth} />

            <main className="flex-grow">
                <div className="mx-auto max-w-6xl px-6 py-16 lg:grid lg:grid-cols-[220px_1fr] lg:gap-16">
                    {/* Índice */}
                    <nav aria-label="Secciones del aviso" className="hidden lg:block">
                        <ol className="sticky top-28 space-y-2 text-sm">
                            {SECTIONS.map(([id, label], i) => (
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
                            <p className="text-sm uppercase tracking-[0.2em] text-neutral-500">Hikari Candles &amp; Co.</p>
                            <h1 className="text-4xl font-light tracking-tight text-neutral-900 text-balance md:text-5xl">
                                Aviso de privacidad integral
                            </h1>
                            <p className="text-lg text-neutral-600 text-pretty">
                                Te explicamos qué datos personales usamos cuando compras en nuestra tienda, para qué y cómo puedes
                                controlarlos, conforme a la Ley Federal de Protección de Datos Personales en Posesión de los Particulares.
                            </p>
                            <p className="text-sm text-neutral-500">Última actualización: <time dateTime={privacy.version}>{privacy.version}</time></p>
                        </header>

                        <Section id="responsable" n={1} title="Responsable">
                            <p>
                                <strong className="text-neutral-900">{responsible}</strong>, quien opera la marca Hikari Candles &amp; Co., con domicilio
                                en {pending(privacy.address, 'domicilio')}, es responsable del tratamiento de tus datos personales.
                            </p>
                            <p>Para cualquier tema de privacidad escríbenos a {contact}{privacy.phone && <> o llámanos al {privacy.phone}</>}.</p>
                        </Section>

                        <Section id="datos" n={2} title="Datos que tratamos">
                            <p>Cuando haces un pedido, solicitas una factura o nos contactas, podemos tratar:</p>
                            <ul>
                                <li><strong className="text-neutral-900">Identificación y contacto:</strong> nombre, correo electrónico y teléfono.</li>
                                <li><strong className="text-neutral-900">Entrega:</strong> dirección, ciudad, estado y código postal.</li>
                                <li><strong className="text-neutral-900">Facturación</strong> (solo si la pides): RFC, nombre o razón social, régimen fiscal, código postal fiscal y uso del CFDI.</li>
                                <li><strong className="text-neutral-900">Pedido:</strong> productos, aromas, notas, fecha del evento y estado del pago.</li>
                            </ul>
                            <p>
                                <strong className="text-neutral-900">No tratamos datos personales sensibles.</strong> Los datos de tu tarjeta los captura
                                y procesa directamente nuestro proveedor de pagos (Stripe); nosotros nunca los recibimos ni los guardamos.
                            </p>
                        </Section>

                        <Section id="finalidades" n={3} title="Para qué los usamos">
                            <p><strong className="text-neutral-900">Finalidades necesarias</strong> para atender tu compra (no requieren tu consentimiento porque derivan de la relación contigo):</p>
                            <ul>
                                <li>Registrar, cobrar, preparar y entregar tu pedido.</li>
                                <li>Enviarte la confirmación y los avisos sobre tu pedido, y darte atención.</li>
                                <li>Emitir tu factura (CFDI) cuando la solicites y cumplir obligaciones fiscales y contables.</li>
                                <li>Atender aclaraciones, cambios o reembolsos.</li>
                            </ul>
                            <p><strong className="text-neutral-900">Finalidades secundarias</strong> (requieren tu consentimiento y puedes negarte sin que afecte tu compra):</p>
                            <ul>
                                <li>Enviarte novedades, promociones o encuestas de satisfacción.</li>
                            </ul>
                            <p>Si no quieres que usemos tus datos para las finalidades secundarias, escríbenos a {contact} en cualquier momento.</p>
                        </Section>

                        <Section id="limitar" n={4} title="Cómo limitar su uso o divulgación">
                            <p>
                                Puedes pedirnos que dejemos de usar tus datos para promociones o que limitemos su uso escribiendo a {contact}.
                                Te incluiremos en nuestra lista interna de exclusión y te confirmaremos por el mismo medio.
                            </p>
                            <p>
                                Para no recibir llamadas o mensajes publicitarios de empresas en general, también puedes inscribirte en el
                                Registro Público para Evitar Publicidad (REPEP) de la Profeco.
                            </p>
                        </Section>

                        <Section id="terceros" n={5} title="Con quién los compartimos">
                            <p>Para cumplir las finalidades necesarias, tus datos los tratan proveedores que actúan por nuestra cuenta y bajo nuestras instrucciones:</p>
                            <ul>
                                <li><strong className="text-neutral-900">Stripe</strong>, procesador de pagos (puede tratarlos fuera de México).</li>
                                <li><strong className="text-neutral-900">Empresas de paquetería</strong>, para entregar tu pedido.</li>
                                <li><strong className="text-neutral-900">Proveedor autorizado de certificación (PAC)</strong> y nuestro contador, para facturar y cumplir obligaciones fiscales.</li>
                                <li><strong className="text-neutral-900">Proveedores de hospedaje web y correo electrónico.</strong></li>
                            </ul>
                            <p>
                                Solo compartiremos tus datos con autoridades cuando una ley o una orden judicial lo exijan. No vendemos tus datos ni
                                los transferimos a terceros para fines propios de ellos, por lo que no realizamos transferencias que requieran tu consentimiento.
                            </p>
                        </Section>

                        <Section id="arco" n={6} title="Tus derechos ARCO y la revocación del consentimiento">
                            <p>
                                Puedes <strong className="text-neutral-900">acceder</strong> a tus datos, <strong className="text-neutral-900">rectificarlos</strong>,
                                pedir su <strong className="text-neutral-900">cancelación</strong> u <strong className="text-neutral-900">oponerte</strong> a su
                                tratamiento, así como revocar tu consentimiento. Envía tu solicitud a {contact} con:
                            </p>
                            <ul>
                                <li>Tu nombre y un correo o medio para responderte.</li>
                                <li>Una identificación oficial (o la de tu representante y el documento que acredite la representación).</li>
                                <li>La descripción clara de los datos y del derecho que quieres ejercer y, si aplica, el folio de tu pedido.</li>
                                <li>Para rectificar, el dato correcto y, si es necesario, un documento que lo respalde.</li>
                            </ul>
                            <p>
                                Te responderemos en un máximo de <strong className="text-neutral-900">20 días</strong> desde que recibamos tu solicitud y, si
                                procede, la haremos efectiva dentro de los <strong className="text-neutral-900">15 días</strong> siguientes. Estos plazos solo
                                pueden ampliarse una vez por un periodo igual cuando el caso lo justifique, y te avisaremos. La respuesta y, en su caso, la
                                copia de tus datos te las enviaremos por correo electrónico.
                            </p>
                            <p>
                                Algunos datos (por ejemplo, los de tus facturas) debemos conservarlos aunque pidas su cancelación, mientras lo exijan
                                las leyes fiscales.
                            </p>
                        </Section>

                        <Section id="conservacion" n={7} title="Conservación y seguridad">
                            <p>
                                Guardamos tus datos mientras sean necesarios para tu pedido y, después, solo durante los plazos que exigen las
                                leyes fiscales y mercantiles. Al terminar esos plazos los eliminamos.
                            </p>
                            <p>
                                El sitio usa conexión cifrada (HTTPS) y solo personal autorizado entra al panel de administración, con permisos
                                limitados según su función.
                            </p>
                        </Section>

                        <Section id="cookies" n={8} title="Cookies y almacenamiento en tu navegador">
                            <p>
                                Usamos solo cookies necesarias para que el sitio funcione (sesión y protección de formularios) y guardamos tu
                                carrito en el almacenamiento local de tu navegador. <strong className="text-neutral-900">No usamos cookies de
                                publicidad ni de rastreo.</strong> Puedes borrarlas desde la configuración de tu navegador; el carrito se vaciará.
                            </p>
                        </Section>

                        <Section id="cambios" n={9} title="Cambios a este aviso">
                            <p>
                                Publicaremos cualquier cambio en esta misma página, con su fecha de actualización arriba. Si cambian las finalidades
                                para las que necesitamos tu consentimiento, te lo pediremos de nuevo.
                            </p>
                        </Section>

                        <Section id="autoridad" n={10} title="Autoridad">
                            <p>
                                Si consideras que tu derecho a la protección de datos personales ha sido vulnerado, puedes acudir a la Secretaría
                                Anticorrupción y Buen Gobierno, autoridad en la materia.
                            </p>
                        </Section>
                    </article>
                </div>
            </main>

            <Footer />
        </div>
    );
}
