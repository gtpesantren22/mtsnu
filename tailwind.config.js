/** @type {import('tailwindcss').Config} */
module.exports = {
  content: [
    "./application/views/**/*.php",
    "./application/helpers/**/*.php",
    "./assets/js/**/*.js",
  ],
  theme: {
    extend: {
      colors: {
        primary: {
          DEFAULT: '#0083C6',
          dark: '#006CA8',
          deep: '#00598A',
          soft: '#E0F2FE',
          'soft-text': '#0C4A6E',
        },
        page: '#F8FAFC',
        text: '#0F172A',
        muted: '#475569',
        border: {
          DEFAULT: '#E2E8F0',
          card: '#E2E8F0',
          input: '#64748B',
        },
        warning: {
          DEFAULT: '#FEF3C7',
          text: '#78350F',
        },
        danger: {
          DEFAULT: '#FEE2E2',
          text: '#7F1D1D',
        },
      },
      fontFamily: {
        sans: ['Inter', 'system-ui', '-apple-system', 'BlinkMacSystemFont', 'Segoe UI', 'Roboto', 'Helvetica Neue', 'Arial', 'sans-serif'],
      },
      borderRadius: {
        'xl': '0.75rem',  // 12px
        '2xl': '1rem',    // 16px (kartu desain sistem)
      },
      minHeight: {
        'touch-mobile': '48px',
        'touch-desktop': '42px',
      },
      boxShadow: {
        'card': '0 1px 3px 0 rgba(0, 0, 0, 0.05), 0 1px 2px -1px rgba(0, 0, 0, 0.05)',
        'card-hover': '0 4px 6px -1px rgba(0, 0, 0, 0.07), 0 2px 4px -2px rgba(0, 0, 0, 0.05)',
      }
    },
  },
  plugins: [],
}

