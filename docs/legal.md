# Páginas legales: decisiones y riesgos

Fecha: 2026-11-26. Páginas: `/terminos-y-condiciones`, `/politica-de-devoluciones`, `/politica-de-envios`, `/aviso-de-privacidad`. Todas están enlazadas en el pie, y el checkout pide aceptar los términos, la política de devoluciones y el aviso.

## Decisiones de Charlotte (HIKARI_PLAN_V2 §1, §3.11, §8)

- **Política de devoluciones:** se publica el texto de Charlotte (`HIKARI_RESPUESTAS_CHARLOTTE.md` §6) **sin revisión legal**. Lo decidió ella.
- **Domicilio:** solo se publica "Torreón, Coahuila, México" (`HIKARI_PRIVACY_ADDRESS`), sin el domicilio completo.
- **Contacto:** `hikari@hikaricandlesandco.com` (`HIKARI_PRIVACY_EMAIL`). Al 24-11-2026 el cPanel de Neubox tenía 0 cuentas de correo, así que hay que crearla o confirmar dónde vive antes de publicarla.
- **Titular:** Charlotte Franco Herrera, persona física (`HIKARI_PRIVACY_RESPONSIBLE`). Ningún dato personal va en el repo; todos van en `.env`.

## Riesgos que asume Charlotte

1. **Derecho de revocación (LFPC art. 56).**
   - En compras a distancia, la ley da al consumidor **5 días hábiles** desde la entrega para revocar la compra sin responsabilidad. Él paga el flete de regreso.
   - La política dice que no hay devoluciones por cambio de opinión, y un texto no puede quitar ese derecho.
   - Si un cliente lo reclama ante Profeco, la página no protege a Hikari.
2. **Plazo de 48 h para reportar daños.**
   - Puede quedar por debajo de lo que reconoce la ley (art. 92: reposición o devolución cuando el producto no corresponde a lo ofrecido).
   - En la práctica conviene atender reclamos fuera de plazo cuando el defecto es claro.
3. **Envío no reembolsable.**
   - Cuando el producto llega dañado o equivocado (art. 92), lo razonable es que Hikari cubra el envío.
   - El texto ya incluye "salvo cuando corresponda conforme a la legislación aplicable".
4. **Domicilio incompleto en el aviso de privacidad.**
   - El art. 15, fr. I de la LFPDPPP (DOF 20-03-2025) pide la identidad y el **domicilio** del responsable.
   - Publicar solo la ciudad es un incumplimiento formal.

## Pendiente por fase

- **Fase 8:** cuando el sitio muestre existencias por sucursal, agregar "entrega inmediata" en los términos. Ya hay un comentario en `TerminosCondiciones.jsx`.
- **Fase 10 (hecho 28-11-2026):** la política de envíos y los términos muestran las tres formas de entrega, las tarifas del `.env` (o cotización por WhatsApp si no hay tarifa) y el envío gratis desde $2,500, igual que el checkout.
- **Fase 11:** confirmar en las páginas el flujo de personalizados (propuesta, anticipo del 50 % y saldo).
- **Fase 13:** si se agrega analítica, poner un aviso de cookies y actualizar la sección 8 del aviso de privacidad.
- **Cada vez que se edite un texto,** subir `terms_version` o `privacy.version` en `config/hikari.php`.
