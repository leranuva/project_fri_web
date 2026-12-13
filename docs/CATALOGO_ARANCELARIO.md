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

Desde el dashboard administrativo, **Consultar arancel** abre el buscador y los filtros por capítulo y nivel. Para abrir enlaces a la página exacta, guarda la copia de 424 páginas en `storage/app/private/tariffs/arancel-comex-002-2023.pdf`. Sin esa copia, el catálogo muestra el enlace a la resolución oficial.

## Libro digital en el dashboard

La sección **Catálogo arancelario** abre el libro de consulta de la Resolución COMEX 002-2023.
Laravel controla el acceso administrativo y sirve la exportación estática desde
`storage/app/private/tariffs/book`. El cotizador y el selector de productos conservan sus fuentes de datos.

Desde la raíz del proyecto, con el PDF original y Node.js 22 o posterior:

```powershell
python -m pip install -r tools/requirements-arancel.txt
python tools/extract_arancel.py "C:/ruta/Arancel 2023.pdf" tools/arancel-web/public/data --compare database/data/comex-002-2023.json
Set-Location tools/arancel-web
npm ci
npm run build
npm run publish:local
```

Visita `/admin/tariff-catalog` con una sesión de administrador. El enlace **Abrir libro en otra pestaña**
permite usar el libro en pantalla completa y volver a abrirlo sin red después de que aparezca
**Disponible sin conexión**. El PDF y el dashboard requieren conexión con el servidor.

El simulador trabaja en USD. Para un arancel específico o mixto reconocido, solicita la cantidad
en la unidad indicada por el documento. Cuando la tarifa depende de una condición, remite a la
nota legal y al PDF. El porcentaje histórico se usa únicamente como referencia.
