/** @type {import('tailwindcss').Config} */
export default {
  content: [
    "./resources/**/*.blade.php",
  ],
  theme: {
    extend: {
      colors: {
        primary: 'rgb(var(--primary-color) / 100%)',
      },
      fontSize: {
        // Extra extra small
        xxs: '0.625rem',
      },
      screens: {
        'xs': '400px',
        // Ultra wide
        'uw': '1800px',
      }
    },
  },
  plugins: [],
}
