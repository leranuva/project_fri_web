# Catálogo arancelario COMEX 002-2023

El catálogo de referencia de `database/data/comex-002-2023.json` contiene 11.183 entradas extraídas de la resolución adjunta, con el código, descripción, unidad, tasa original, observaciones y página de origen. Para validar una clasificación o una tasa vigente, consulta el [arancel oficial de SENAE](https://mesadeservicios.aduana.gob.ec/arancel/).

Con la base de destino configurada para el entorno de pruebas, ejecuta:

```sh
php artisan migrate
php artisan tariff:import database/data/comex-002-2023.json
php artisan tariff:link-reviewed
php artisan tariff:link-reviewed --apply
php artisan storage:link
```

La importación es repetible. El comando de vínculos muestra el resultado previsto de forma predeterminada y escribe al pasar `--apply`. Usa la clave del producto, comprueba ambos códigos originales y conserva cualquier vínculo diferente. El lote contiene 126 coincidencias revisadas. Los productos fuera del lote siguen pendientes de revisión.

El selector de Crear y Editar producto permite buscar por descripción o código. Al elegir una subpartida nacional, deriva NANDINA y la partida. El cotizador conserva las tasas configuradas en cada producto.

Las imágenes públicas recuperadas del blog y del carrusel se incluyen en `storage/app/public`. El respaldo SQL, los usuarios, los datos operativos y las credenciales de OAuth se administran fuera de Git.
