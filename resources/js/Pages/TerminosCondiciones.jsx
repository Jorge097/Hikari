import { Link } from '@inertiajs/react';
import { LegalDocument, LegalSection, MailLink, pending } from '@/Components/LegalDocument';

// Basado en la LFPC: arts. 7 bis (precio total), 56 (revocación), 76 bis (comercio electrónico) y 92 (reposición o devolución)
const SECTIONS = [
    ['proveedor', 'Quién vende'],
    ['productos', 'Productos'],
    ['precios', 'Precios y pagos'],
    ['pedidos', 'Pedidos y elaboración'],
    ['entregas', 'Entregas y envíos'],
    ['cancelaciones', 'Cancelaciones'],
    ['devoluciones', 'Devoluciones y garantía'],
    ['facturacion', 'Facturación'],
    ['cuidados', 'Uso seguro de las velas'],
    ['propiedad', 'Propiedad intelectual'],
    ['cambios', 'Cambios a estos términos'],
    ['quejas', 'Quejas y ley aplicable'],
];

const money = new Intl.NumberFormat('es-MX', { style: 'currency', currency: 'MXN' });

export default function TerminosCondiciones({ version, contact, shippingNationalCents }) {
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
                    <li><strong>Domicilio:</strong> {pending(contact.address, 'domicilio')}.</li>
                    <li><strong>Correo:</strong> {email}.</li>
                    {contact.phone && <li><strong>Teléfono y WhatsApp:</strong> {contact.phone}.</li>}
                </ul>
                <p>
                    También puedes encontrarnos en nuestros locales, listados en{' '}
                    <Link href={`${route('conocenos')}#locales`} className="font-semibold text-neutral-900 underline underline-offset-4 hover:text-orange-600">Conócenos</Link>.
                </p>
            </LegalSection>

            <LegalSection id="productos" n={2} title="Productos">
                <p>
                    Nuestras velas son artesanales y se hacen a mano, por lo que cada pieza puede tener pequeñas variaciones de color,
                    textura o forma respecto a las fotos. Estas variaciones son propias del proceso y no se consideran defectos.
                </p>
                <p>
                    Los colores pueden verse distintos según la pantalla. Las medidas, aromas y tamaños disponibles se indican en cada producto.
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
                    <li>Tu pedido se confirma cuando el pago se acredita. Te avisaremos por correo.</li>
                    <li>No hacemos cargos recurrentes ni suscripciones.</li>
                </ul>
            </LegalSection>

            <LegalSection id="pedidos" n={4} title="Pedidos y elaboración">
                <p>
                    Elaboramos las velas sobre pedido. Al recibir tu pago te confirmaremos por correo o WhatsApp el tiempo estimado de
                    elaboración y entrega. Si indicaste la fecha de un evento, haremos lo posible por tenerlo antes; si no fuera posible,
                    te avisaremos para que decidas si mantienes o cancelas el pedido.
                </p>
                <p>
                    Si después de pagar un producto ya no estuviera disponible, te lo diremos y podrás elegir otro o recibir el reembolso completo.
                </p>
            </LegalSection>

            <LegalSection id="entregas" n={5} title="Entregas y envíos">
                <ul>
                    <li>
                        <strong>Entrega local o recoger:</strong> sin costo en La Laguna. Coordinamos contigo por WhatsApp el lugar, día y hora.
                    </li>
                    <li>
                        <strong>Envío nacional:</strong>{' '}
                        {shippingNationalCents > 0
                            ? <>{money.format(shippingNationalCents / 100)} por pedido, que se suma al total antes de pagar.</>
                            : <>el costo se muestra antes de pagar.</>}{' '}
                        Te enviaremos la guía de rastreo cuando salga tu paquete.
                    </li>
                    <li>Revisa que tu dirección esté completa: si la paquetería no puede entregar por un dato incorrecto, el reenvío podría tener costo.</li>
                    <li>Al recibir tu pedido, revísalo y avísanos lo antes posible si llegó dañado, con fotos del empaque y del producto.</li>
                </ul>
            </LegalSection>

            <LegalSection id="cancelaciones" n={6} title="Cancelaciones">
                <p>
                    Puedes cancelar tu pedido escribiéndonos a {email}. Si todavía no empezamos a elaborarlo, te devolvemos el total pagado.
                    Si ya está en elaboración o listo, aplica lo que se describe en la siguiente sección.
                </p>
            </LegalSection>

            <LegalSection id="devoluciones" n={7} title="Devoluciones y garantía">
                <p>
                    <strong>Derecho a revocar la compra.</strong> Como compraste a distancia, tienes <strong>5 días hábiles</strong> a partir
                    de que recibes tu pedido para arrepentirte, sin necesidad de dar una razón. Avísanos por correo o WhatsApp dentro de ese
                    plazo y devuelve el producto sin usar y en su empaque. Te reembolsaremos lo que pagaste; el costo de flete y seguro de la
                    devolución corre por tu cuenta.
                </p>
                <p>
                    <strong>Producto dañado o diferente.</strong> Si tu vela llega rota o dañada, con menos piezas de las que pediste, o no
                    corresponde al producto, aroma o tamaño que compraste, puedes elegir que te la <strong>repongamos</strong> o que te{' '}
                    <strong>devolvamos lo pagado</strong>. En este caso nosotros cubrimos el envío.
                </p>
                <p>
                    Los reembolsos se hacen por el mismo medio con el que pagaste, salvo que en ese momento aceptes otro.
                </p>
            </LegalSection>

            <LegalSection id="facturacion" n={8} title="Facturación">
                <p>
                    Si necesitas factura (CFDI), solicítala en{' '}
                    <Link href={route('invoice.request')} className="font-semibold text-neutral-900 underline underline-offset-4 hover:text-orange-600">Solicitar factura</Link>{' '}
                    con el folio de tu pedido. Te recomendamos pedirla dentro del mismo mes de tu compra, conforme a las reglas del SAT.
                </p>
            </LegalSection>

            <LegalSection id="cuidados" n={9} title="Uso seguro de las velas">
                <ul>
                    <li>Nunca dejes una vela encendida sin supervisión ni al alcance de niños o mascotas.</li>
                    <li>Colócala sobre una superficie estable y resistente al calor, lejos de cortinas y objetos que puedan prenderse.</li>
                    <li>Haz encendidos cortos y apágala antes de que la llama llegue a la base o al envase.</li>
                    <li>Algunas piezas son principalmente decorativas; en cada producto te indicamos su uso ideal.</li>
                </ul>
                <p>No somos responsables por daños causados por no seguir estas indicaciones.</p>
            </LegalSection>

            <LegalSection id="propiedad" n={10} title="Propiedad intelectual">
                <p>
                    La marca Hikari, los diseños, las fotografías y los textos de este sitio son de Hikari Candles &amp; Co. No puedes
                    copiarlos ni usarlos con fines comerciales sin nuestro permiso por escrito.
                </p>
            </LegalSection>

            <LegalSection id="cambios" n={11} title="Cambios a estos términos">
                <p>
                    Podemos actualizar estos términos; la versión vigente es la publicada en esta página con su fecha de actualización.
                    Tu pedido se rige por los términos vigentes el día que lo hiciste.
                </p>
            </LegalSection>

            <LegalSection id="quejas" n={12} title="Quejas y ley aplicable">
                <p>
                    Si tienes un problema con tu compra, escríbenos a {email}: queremos resolverlo. También puedes acudir a la Procuraduría
                    Federal del Consumidor (Profeco).
                </p>
                <p>
                    Estos términos se rigen por las leyes de México, en especial la Ley Federal de Protección al Consumidor. El uso de tus
                    datos personales se explica en nuestro{' '}
                    <Link href={route('privacy')} className="font-semibold text-neutral-900 underline underline-offset-4 hover:text-orange-600">aviso de privacidad</Link>.
                </p>
            </LegalSection>
        </LegalDocument>
    );
}
