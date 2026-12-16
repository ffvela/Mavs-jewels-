-- Agrega el N° de orden de flete de Starken a los pedidos (aviso de envío al cliente).
-- Solo para bases de datos que ya existen; las nuevas lo traen desde schema.sql.
ALTER TABLE pedido ADD COLUMN orden_flete VARCHAR(20) NULL AFTER fecha_pago;
