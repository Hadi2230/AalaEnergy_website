import type { Config } from 'tailwindcss';

export default {
  content: ['./index.html', './src/**/*.{ts,tsx}'],
  theme: {
    extend: {
      colors: {
        ink: {
          950: '#050B16',
          900: '#071026'
        },
        brand: {
          green: '#00FF88',
          cyan: '#22D3EE',
          blue: '#3B82F6'
        }
      },
      boxShadow: {
        glow: '0 0 0 1px rgba(34, 211, 238, 0.18), 0 18px 55px rgba(0, 0, 0, 0.55)'
      },
      borderRadius: {
        xl2: '1.25rem'
      }
    }
  },
  plugins: []
} satisfies Config;
