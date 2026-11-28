import { Link } from '@inertiajs/react';
import { LegalDocument, LegalSection, MailLink, pending } from '@/Components/LegalDocument';

// Políticas de devoluciones y envíos en sus propias páginas (decisión de Charlotte: ver docs/legal.md)
const SECTIONS = [
    ['proveedor', 'Quién vende'],
    ['productos', 'Productos'],
    ['precios', 'Precios y pagos'],
    ['pedidos', 'Pedidos y elaboración'],
    ['entregas', 'Entregas y envíos'],
    ['devoluciones', 'Cancelaciones y devoluciones'],
    ['facturacion', 'Facturación'],
    ['cuidados', 'Uso seguro de las velas'],
    ['propiedad', 'Propiedad intelectual'],
    ['cambios', 'Cambios a estos términos'],
    ['quejas', 'Quejas y ley aplicable'],
];

const range = ([from, to]) => `${from} a ${to} días hábiles`;
const linkClass = 'font-semibold text-neutral-900 underline underline-offset-4 hover:text-orange-600';
const money = new Intl.NumberFormat('es-MX', { style: 'currency', currency: 'MXN', maximumFractionDigits: 0 });

export default function TerminosCondiciones({ version, contact, productionDays, freeShippingFromCents }) {
    const email = <MailLink email={contact.email} />;

    return (
        <LegalDocument
            title="Términos y condiciones"
            intro="Las reglas de compra en hikaricandlesandco.com. Al hacer un pedido aceptas estos términos; léelos con calma y escríbenos si algo no queda claro."
            version={version}
            sections={SECTIONS}
        >
            <LegalSection id="proveedor" n={1} title="Quién vende">
                <p>
                    Los productos los vende <strong>{pending(contact.responsible, 'nombre del responsable')}</strong>, quien opera la marca
                    Hikari Candles &amp; Co.
                </p>
                <ul>
                    <li><strong>Ubicación:</strong> {pending(contact.address, 'ubicación')}.</li>
                    <li><strong>Correo:</strong> {email}.</li>
                    {contact.phone && <li><strong>Teléfono y WhatsApp:</strong> {contact.phone}.</li>}
                </ul>
                <p>
                    También puedes encontrarnos en nuestros locales, listados en{' '}
                    <Link href={`${route('conocenos')}#locales`} className={linkClass}>Conócenos</Link>.
                </p>
            </LegalSection>

            <LegalSection id="productos" n={2} title="Productos">
                <p>
                    Nuestras velas son artesanales y se hacen a mano, por lo que cada pieza puede tener pequeñas variaciones de color,
                    textura o forma respecto a las fotos. Estas variaciones son propias del proceso y no se consideran defectos.
                </p>
                <p>
                    Los colores pueden verse distintos según la pantalla. Las medidas, aromas, colores y tamaños disponibles se indican en
                    cada producto, y los eliges antes de agregarlo a tu carrito.
                </p>
                <p>
                    Las colecciones de temporada, como la navideña, están disponibles por tiempo limitado o hasta agotar existencias.
                </p>
            </LegalSection>

            <LegalSection id="precios" n={3} title="Precios y pagos">
                <ul>
                    <li>Los precios están en pesos mexicanos (MXN) e <strong>incluyen IVA</strong>.</li>
                    <li>
                        Antes de pagar verás el <strong>total a pagar</strong>, con el costo de envío si aplica. No hay cargos adicionales después.
                    </li>
                    <li>
                        Los pagos se procesan con <strong>Stripe</strong>: tarjeta de crédito o débito y los demás métodos que aparezcan al pagar
                        (por ejemplo, efectivo en OXXO o transferencia, cuando estén disponibles). Nosotros nunca vemos ni guardamos los datos de tu tarjeta.
                    </li>
                    <li>En compras en línea, tu pedido se confirma cuando el pago se acredita. Te avisaremos por correo.</li>
                    <li>
                        <strong>Pedidos por WhatsApp:</strong> el total y la forma de pago (pago completo, anticipo o pago al entregar) se
                        acuerdan por escrito en ese chat antes de elaborar tu pedido.
                    </li>
                    <li>
                        <strong>Bazares y eventos:</strong> pagas en el momento, en efectivo o con tarjeta en terminal, y te llevas tu compra.
                    </li>
                    <li>No hacemos cargos recurrentes ni suscripciones.</li>
                </ul>
            </LegalSection>

            <LegalSection id="pedidos" n={4} title="Pedidos y elaboración">
                <ul>
                    {/* Fase 8: agregar "entrega inmediata" cuando el sitio muestre existencias */}
                    <li><strong>Bajo pedido:</strong> {range(productionDays.standard)} de elaboración desde que se confirma tu pago.</li>
                    <li>
                        <strong>Personalizados:</strong> {range(productionDays.custom)} desde que apruebas la propuesta de diseño y pagas el
                        anticipo del 50 %; el 50 % restante se paga antes de la entrega.
                    </li>
                </ul>
                <p>
                    Los tiempos dependen de materiales y volumen de pedidos. Si después de pagar un producto ya no estuviera disponible, te
                    avisaremos para que elijas otro, esperes su elaboración o recibas el reembolso.
                </p>
            </LegalSection>

            <LegalSection id="entregas" n={5} title="Entregas y envíos">
                <p>
                    Puedes recoger tu pedido sin costo en uno de nuestros locales, recibirlo a domicilio en La Laguna (Torreón, Gómez
                    Palacio y Lerdo) o pedir envío nacional por paquetería
                    {freeShippingFromCents > 0 && <>; el envío es gratis en compras desde {money.format(freeShippingFromCents / 100)}</>}.
                    Los tiempos, costos y condiciones están en nuestra{' '}
                    <Link href={route('shipping')} className={linkClass}>política de envíos</Link>.
                </p>
            </LegalSection>

            <LegalSection id="devoluciones" n={6} title="Cancelaciones y devoluciones">
                <p>
                    Las cancelaciones, devoluciones, cambios y reembolsos se rigen por nuestra{' '}
                    <Link href={route('returns')} className={linkClass}>política de reembolsos, devoluciones y cancelaciones</Link>.
                    En resumen: puedes cancelar dentro de las primeras 24 horas si el pedido no ha empezado a elaborarse, y los daños o
                    errores en tu pedido se reportan dentro de las 48 horas siguientes a recibirlo, con fotos.
                </p>
            </LegalSection>

            <LegalSection id="facturacion" n={7} title="Facturación">
                <p>
                    Si necesitas factura (CFDI), solicítala en{' '}
                    <Link href={route('invoice.request')} className={linkClass}>Solicitar factura</Link>{' '}
                    con el folio de tu pedido. Te recomendamos pedirla dentro del mismo mes de tu compra, conforme a las reglas del SAT.
                </p>
                {contact.billing && (
                    <p>
                        Dudas sobre tu factura: <MailLink email={contact.billing} />.
                    </p>
                )}
            </LegalSection>

            <LegalSection id="cuidados" n={8} title="Uso seguro de las velas">
                <ul>
                    <li>Nunca dejes una vela encendida sin supervisión ni al alcance de niños o mascotas.</li>
                    <li>Colócala sobre una superficie estable y resistente al calor, lejos de cortinas y objetos que puedan prenderse.</li>
                    <li>Haz encendidos cortos y apágala antes de que la llama llegue a la base o al envase.</li>
                    <li>Algunas piezas son principalmente decorativas; en cada producto te indicamos su uso ideal.</li>
                </ul>
                <p>No somos responsables por daños causados por no seguir estas indicaciones.</p>
            </LegalSection>

            <LegalSection id="propiedad" n={9} title="Propiedad intelectual">
                <p>
                    La marca Hikari, los diseños, las fotografías y los textos de este sitio son de Hikari Candles &amp; Co. No puedes
                    copiarlos ni usarlos con fines comerciales sin nuestro permiso por escrito.
                </p>
            </LegalSection>

            <LegalSection id="cambios" n={10} title="Cambios a estos términos">
                <p>
                    Podemos actualizar estos términos; la versión vigente es la publicada en esta página con su fecha de actualización.
                    Tu pedido se rige por los términos vigentes el día que lo hiciste.
                </p>
            </LegalSection>

            <LegalSection id="quejas" n={11} title="Quejas y ley aplicable">
                <p>
                    Si tienes un problema con tu compra, escríbenos a {email}: queremos resolverlo. También puedes acudir a la Procuraduría
                    Federal del Consumidor (Profeco).
                </p>
                <p>
                    Estos términos se rigen por las leyes de México, en especial la Ley Federal de Protección al Consumidor. El uso de tus
                    datos personales se explica en nuestro{' '}
                    <Link href={route('privacy')} className={linkClass}>aviso de privacidad</Link>.
                </p>
            </LegalSection>
        </LegalDocument>
    );
}
