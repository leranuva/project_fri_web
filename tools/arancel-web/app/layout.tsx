import type { Metadata, Viewport } from 'next';
import '@fontsource/jetbrains-mono/latin-400.css';
import '@fontsource/jetbrains-mono/latin-700.css';
import '@fontsource-variable/figtree';
import './styles.css';
import { base } from './catalog';

export const metadata: Metadata = {
  title: 'Arancel del Ecuador | Flat Rate Imports',
  description: 'Libro digital de la Resolución COMEX 002-2023.',
  manifest: '/admin/tariff-catalog/book/manifest.webmanifest',
};
export const viewport: Viewport = { themeColor: '#764ba2' };

export default function RootLayout({ children }: Readonly<{ children: React.ReactNode }>) {
  return <html lang="es">
    <head><link rel="stylesheet" href={base + 'theme.css'} /></head>
    <body>{children}</body>
  </html>;
}
