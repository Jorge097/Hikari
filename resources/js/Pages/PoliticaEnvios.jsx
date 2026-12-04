import { Link } from '@inertiajs/react';
import { LegalDocument, LegalSection, MailLink } from '@/Components/LegalDocument';

const SECTIONS = [
    ['tiempos', 'Tiempos de elaboración'],
    ['opciones', 'Formas de entrega'],
    ['costos', 'Costos de envío'],
    ['rastreo', 'Rastreo y recepción'],
    ['contacto', 'Contacto'],
];

const money = new Intl.NumberFormat('es-MX', { style: 'currency', currency: 'MXN', maximumFractionDigits: 0 });
const range = ([from, to]) => `${from} a ${to} días hábiles`;
const linkClass = 'font-semibold text-neutral-900 underline underline-offset-4 hover:text-orange-600';

// Tarifa configurada o cotización por WhatsApp (igual que el checkout)
const rate = (cents) => (cents > 0 ? <>{money.format(cents / 100)} por pedido</> : 'te la cotizamos por WhatsApp');

export default function PoliticaEnvios({ version, contact, productionDays, shippingNationalCents, shippingLocalCents, freeShippingFromCents }) {
    const email = <MailLink email={contact.email} />;

    return (
        <LegalDocument
            title="Política de envíos"
            intro="Cómo y cuándo llega tu pedido. Los días se cuentan en días hábiles (lunes a viernes, sin días festivos)."
            version={version}
            sections={SECTIONS}
        >
            <LegalSection id="tiempos" n={1} title="Tiempos de elaboración">
                <ul>
                    <li><strong>Pedido normal:</strong> {range(productionDays.standard)} a partir de que se confirma tu pago.</li>
                    <li>
                        <strong>Pedido personalizado:</strong> {range(productionDays.custom)} a partir de que apruebas la propuesta de diseño
                        y pagas el anticipo.
                    </li>
                </ul>
                <p>Los tiempos están sujetos a disponibilidad de materiales y volumen de pedidos; si cambian, te avisaremos.</p>
            </LegalSection>

            <LegalSection id="opciones" n={2} title="Formas de entrega">
                <p>Al pagar eliges una de estas opciones:</p>
                <ul>
                    <li>
                        <strong>Recoger en local:</strong> sin costo, en el local que elijas. Te avisamos cuando tu pedido esté listo; lleva tu
                        folio al recogerlo. Conoce los locales y sus horarios en{' '}
                        <Link href={`${route('conocenos')}#locales`} className={linkClass}>Conócenos</Link>.
                    </li>
                    <li><strong>Entrega a domicilio en La Laguna:</strong> Torreón, Gómez Palacio y Lerdo.</li>
                    <li><strong>Envío nacional:</strong> a todo México por paquetería.</li>
                </ul>
            </LegalSection>

            <LegalSection id="costos" n={3} title="Costos de envío">
                <ul>
                    <li><strong>Recoger en local:</strong> gratis.</li>
                    <li><strong>Domicilio en La Laguna:</strong> {rate(shippingLocalCents)}.</li>
                    <li><strong>Envío nacional:</strong> {rate(shippingNationalCents)}.</li>
                    {freeShippingFromCents > 0 && (
                        <li>
                            <strong>Envío gratis</strong> a domicilio y nacional en compras desde {money.format(freeShippingFromCents / 100)}.
                        </li>
                    )}
                </ul>
                <p>El costo se muestra antes de pagar, sumado al total. No hay cargos adicionales después.</p>
            </LegalSection>

            <LegalSection id="rastreo" n={4} title="Rastreo y recepción">
                <ul>
                    <li>En envíos nacionales te enviaremos la paquetería y el número de guía para rastrear tu paquete.</li>
                    <li>Revisa que tu dirección esté completa: si no se puede entregar por un dato incorrecto, el reenvío puede tener costo.</li>
                    <li>
                        Al recibir tu pedido revísalo. Si llegó dañado o incompleto, repórtalo según nuestra{' '}
                        <Link href={route('returns')} className={linkClass}>política de devoluciones</Link>.
                    </li>
                </ul>
            </LegalSection>

            <LegalSection id="contacto" n={5} title="Contacto">
                <p>¿Dudas sobre tu envío? Escríbenos a {email}{contact.phone && <> o por WhatsApp al {contact.phone}</>}.</p>
            </LegalSection>
        </LegalDocument>
    );
}
