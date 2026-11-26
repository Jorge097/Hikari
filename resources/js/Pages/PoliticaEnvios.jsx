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

export default function PoliticaEnvios({ version, contact, productionDays, shippingNationalCents }) {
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
                <ul>
                    <li>
                        <strong>Recoger o entrega local:</strong> sin costo en La Laguna. Coordinamos contigo por WhatsApp el lugar, día y hora.
                        Conoce nuestros locales en{' '}
                        <Link href={`${route('conocenos')}#locales`} className="font-semibold text-neutral-900 underline underline-offset-4 hover:text-orange-600">Conócenos</Link>.
                    </li>
                    <li><strong>Envío a domicilio:</strong> a todo México por paquetería.</li>
                </ul>
            </LegalSection>

            <LegalSection id="costos" n={3} title="Costos de envío">
                <p>
                    El costo del envío a domicilio depende del destino y se muestra antes de pagar, sumado al total.
                    {shippingNationalCents > 0 && <> Hoy la tarifa es de {money.format(shippingNationalCents / 100)} por pedido.</>}
                </p>
            </LegalSection>

            <LegalSection id="rastreo" n={4} title="Rastreo y recepción">
                <ul>
                    <li>Cuando salga tu paquete te enviaremos la paquetería y el número de guía para rastrearlo.</li>
                    <li>Revisa que tu dirección esté completa: si la paquetería no puede entregar por un dato incorrecto, el reenvío puede tener costo.</li>
                    <li>
                        Al recibir tu pedido revísalo. Si llegó dañado o incompleto, repórtalo según nuestra{' '}
                        <Link href={route('returns')} className="font-semibold text-neutral-900 underline underline-offset-4 hover:text-orange-600">política de devoluciones</Link>.
                    </li>
                </ul>
            </LegalSection>

            <LegalSection id="contacto" n={5} title="Contacto">
                <p>¿Dudas sobre tu envío? Escríbenos a {email}{contact.phone && <> o por WhatsApp al {contact.phone}</>}.</p>
            </LegalSection>
        </LegalDocument>
    );
}
