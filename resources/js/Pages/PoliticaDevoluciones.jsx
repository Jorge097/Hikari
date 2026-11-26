import { LegalDocument, LegalSection, MailLink } from '@/Components/LegalDocument';

// Texto de Charlotte (HIKARI_RESPUESTAS_CHARLOTTE §6), publicado sin revisión legal por decisión suya: ver docs/legal.md
const SECTIONS = [
    ['cancelaciones', 'Cancelaciones de pedidos'],
    ['personalizados', 'Productos personalizados'],
    ['devoluciones', 'Devoluciones y cambios'],
    ['danados', 'Productos dañados o pedidos incorrectos'],
    ['reembolsos', 'Reembolsos'],
    ['contacto', 'Contacto'],
];

export default function PoliticaDevoluciones({ version, contact }) {
    const email = <MailLink email={contact.email} />;

    return (
        <LegalDocument
            title="Política de reembolsos, devoluciones y cancelaciones"
            intro="En HIKARI Candles & Co. elaboramos nuestros productos con dedicación y cuidado. Por ello, contamos con las siguientes condiciones para cambios, devoluciones, cancelaciones y reembolsos."
            version={version}
            sections={SECTIONS}
        >
            <LegalSection id="cancelaciones" n={1} title="Cancelaciones de pedidos">
                <p>
                    Las cancelaciones podrán solicitarse dentro de las <strong>primeras 24 horas</strong> posteriores a la compra, siempre que
                    el pedido no haya comenzado su proceso de elaboración o preparación. Una vez iniciado el proceso de producción, no será
                    posible garantizar la cancelación ni el reembolso. Los pedidos que ya hayan sido enviados no podrán cancelarse.
                </p>
            </LegalSection>

            <LegalSection id="personalizados" n={2} title="Productos personalizados">
                <p>
                    Los productos elaborados bajo pedido, personalizados o diseñados especialmente para el cliente no admiten cancelaciones
                    ni devoluciones por cambio de opinión una vez iniciada su elaboración. Es responsabilidad del cliente revisar y confirmar
                    los detalles de personalización antes de aprobar el pedido.
                </p>
            </LegalSection>

            <LegalSection id="devoluciones" n={3} title="Devoluciones y cambios">
                <p>
                    Debido a la naturaleza artesanal y delicada de nuestros productos, no aceptamos devoluciones por cambio de opinión,
                    elección incorrecta de fragancia o preferencias personales.
                </p>
                <p>
                    Si el producto presenta defectos de fabricación, daños o llega en condiciones distintas a las ofrecidas, comunícate con
                    nosotros para evaluar una solución. Los reportes deberán realizarse dentro de las <strong>primeras 48 horas</strong>{' '}
                    posteriores a la recepción del pedido, acompañados de fotografías o evidencia del producto y su empaque.
                </p>
            </LegalSection>

            <LegalSection id="danados" n={4} title="Productos dañados o pedidos incorrectos">
                <p>
                    Si el pedido llega dañado, incompleto o contiene un producto diferente al solicitado, HIKARI Candles &amp; Co. revisará
                    el caso y, cuando corresponda, ofrecerá una reposición, cambio o reembolso.
                </p>
            </LegalSection>

            <LegalSection id="reembolsos" n={5} title="Reembolsos">
                <p>
                    Los reembolsos aprobados se realizarán preferentemente mediante el método de pago original, conforme a los tiempos de
                    procesamiento de la institución financiera o plataforma de pago.
                </p>
                <p>
                    Los gastos de envío no serán reembolsables cuando el servicio haya sido prestado correctamente, salvo cuando corresponda
                    conforme a la legislación aplicable. En caso de cancelación autorizada antes del inicio de producción, se devolverá el
                    importe correspondiente conforme a las condiciones aplicables.
                </p>
            </LegalSection>

            <LegalSection id="contacto" n={6} title="Contacto">
                <p>Para solicitar una cancelación, reportar algún inconveniente o consultar el estado de un reembolso:</p>
                <ul>
                    <li><strong>Correo:</strong> {email}</li>
                    <li><strong>Sitio web:</strong> hikaricandlesandco.com</li>
                </ul>
            </LegalSection>
        </LegalDocument>
    );
}
