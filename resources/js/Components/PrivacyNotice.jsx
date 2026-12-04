import { usePage } from '@inertiajs/react';

// Aviso simplificado (art. 16, fr. II LFPDPPP): fracciones I a IV del art. 15 + liga al integral
export default function PrivacyNotice({ purpose }) {
    const { privacy } = usePage().props;
    const responsible = privacy?.responsible || 'Hikari Candles & Co.';

    return (
        <p className="text-xs leading-relaxed text-gray-500 text-pretty">
            <strong className="font-semibold text-gray-600">Aviso de privacidad simplificado.</strong>{' '}
            {responsible} usará los datos de este formulario para {purpose}. No pedimos datos sensibles. Con tu
            permiso también podríamos enviarte novedades; puedes negarte o limitar el uso de tus datos escribiendo a{' '}
            {privacy?.email || 'nuestro correo de contacto'}. Consulta el{' '}
            <a href={route('privacy')} target="_blank" rel="noopener noreferrer" className="font-semibold underline underline-offset-2 hover:text-orange-600">
                aviso de privacidad integral
            </a>.
        </p>
    );
}
