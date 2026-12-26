// Tailwind CSS v3: merge into theme.extend in tailwind.config.js
// Note: "sky" and "slate" here replace the built-in palettes of those names (sky-500 etc.). Rename them if you use those.
module.exports = {
  theme: {
    extend: {
      colors: {
        breeze: '#1B66C9', sky: '#7CC4FF', ink: '#0B1E3A', sun: '#FFB020',
        mist: '#E7F1FD', cloud: '#F5F9FF', slate: '#4A5D78', line: '#DCE7F5', field: '#CFE0F5',
        success: { DEFAULT: '#18794E', bg: '#E4F4EC' },
        warning: { DEFAULT: '#8A5A00', bg: '#FFF4DB' },
        danger: '#B4372A',
      },
      fontFamily: {
        display: ['"Bricolage Grotesque"', 'system-ui', 'sans-serif'],
        sans: ['"Plus Jakarta Sans"', 'system-ui', 'sans-serif'],
      },
      borderRadius: { card: '16px', btn: '12px' },
    },
  },
};
