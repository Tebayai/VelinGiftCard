/** @type {import('tailwindcss').Config} */
// Tokens Vélin. Source de vérité : docs/02-design/Guide_de_style_velin.html.
// Toute modification ici doit être reportée dans la charte, et inversement.
module.exports = {
  content: [
    './assets/**/*.js',
    './templates/**/*.html.twig',
    './src/**/*.php',
  ],
  theme: {
    extend: {
      colors: {
        // Fond de page et surfaces
        beige: { 50: '#FAF6F0', 100: '#F1E9DD' },
        // Texte
        encre: '#1F1416', // 16,67:1 sur beige-50
        chaud: '#6B5A55', // 6,06:1 sur beige-50, texte secondaire
        // Marque
        bordeaux: {
          DEFAULT: '#4A1220',  // boutons, focus — 13,95:1 sur beige-50
          profond: '#2A0A13',  // carte, pied de page
        },
        or: {
          DEFAULT: '#B8924A',  // 2,69:1 — DÉCORATIF UNIQUEMENT, jamais de texte ni de bordure porteuse d'information
          clair: '#D4B572',    // 7,62:1 sur bordeaux — texte sur bordeaux, illustration
          fonce: '#7A5C1E',    // 5,78:1 sur beige-50 — texte doré sur fond clair
        },
        bordure: '#8C7B73', // 3,75:1 — bordures de champs
        erreur: '#A32018',  // 7,02:1 sur beige-50
        succes: '#2F6B4F',  // 5,85:1 sur beige-50
      },
      fontFamily: {
        titre: ['"Cormorant Garamond"', 'Georgia', 'serif'],
        corps: ['Jost', 'system-ui', 'sans-serif'],
      },
      borderRadius: {
        champ: '2px',
        carte: '4px',
      },
      boxShadow: {
        legere: '0 1px 3px rgba(42,10,19,.08)',
        carte: '0 18px 40px -12px rgba(42,10,19,.18)',
      },
      transitionTimingFunction: {
        velin: 'cubic-bezier(0.22, 1, 0.36, 1)',
      },
      keyframes: {
        draw: { from: { strokeDashoffset: '1' }, to: { strokeDashoffset: '0' } },
        rise: {
          from: { opacity: '0', transform: 'translateY(8px)' },
          to: { opacity: '1', transform: 'none' },
        },
      },
      animation: {
        draw: 'draw 1.4s cubic-bezier(0.22,1,0.36,1) both',
        rise: 'rise .7s cubic-bezier(0.22,1,0.36,1) both',
      },
    },
  },
  plugins: [],
}
